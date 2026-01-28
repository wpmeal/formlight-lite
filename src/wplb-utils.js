(function (root, factory) {
  if (typeof module !== "undefined" && module.exports) {
    // ✅ Node / Jest
    module.exports = factory(require("jquery"));
  } else {
    // ✅ Browser (WordPress)
    root.WPLBtUtils = factory(root.jQuery);
  }
})(typeof window !== "undefined" ? window : this, function ($) {
  "use strict";

  class WPLBtUtils {
    constructor(stripeInstance, ajaxConfig, $) {
      this.stripe = stripeInstance;
      this.ajaxConfig = ajaxConfig;
      this.$ = $;
      this.cards = {}; // store Stripe card instances by form ID
    }

    // --- Stripe Methods ---
    initStripeCard($form, formId) {
      if (!this.stripe) return null;

      const cardId = `card-element-${formId}`;
      const errorId = `card-errors-${formId}`;

      const stripeFields = `<div class="form-group field-stripe">
                <label for="${cardId}" class="form-label">Card Details</label>
                <div id="${cardId}" class="form-control wplb-card-element"></div>
                <div id="${errorId}" class="wplb-error-message" role="alert"></div>
            </div>`;

      $form.children().first().children().last().before(stripeFields);

      const elements = this.stripe.elements();
      const card = elements.create("card");
      card.mount(`#${cardId}`);
      this.cards[formId] = { card, errorId };

      return { card, errorId };
    }

    handleStripePayment($form, data, res, clientSecret, $msgBox) {
      const formId = $form.attr("id");
      const cardObj = this.cards[formId];
      if (!this.stripe || !cardObj) {
        $msgBox
          .html(`<p class='wplb-error'>${wplb_ajax.strings.stripeNotReady}</p>`)
          .css("color", "red");
        return;
      }

      const billingDetails = {};
      ["name", "email", "phone"].forEach((key) => {
        if (data[key]) billingDetails[key] = data[key];
      });

      const address = {};
      ["address_line1", "city", "state", "postal_code", "country"].forEach(
        (key) => {
          if (data[key]) address[key.replace("address_", "")] = data[key];
        }
      );
      if (Object.keys(address).length > 0) billingDetails.address = address;

      this.stripe
        .confirmCardPayment(clientSecret, {
          payment_method: {
            card: cardObj.card,
            billing_details: billingDetails,
          },
        })
        .then((result) => {
          if (result.error) {
            $msgBox
              .html(
                `<p class='wplb-error'>${wplb_ajax.strings.paymentFailed} ${result.error?.message}</p>`
              )
              .css("color", "red");
          } else if (result.paymentIntent?.status === "succeeded") {
            this.finalizeSubmission(res, result.paymentIntent, $msgBox);
          }
        });
    }

    // --- PayPal Methods ---
    handlePayPalRedirect(data, response, $msgBox) {
      const links = response.response?.api_result?.links;
      if (Array.isArray(links) && links.length > 0) {
        const approveLink = links.find((link) => link.rel === "approve");
        if (approveLink) window.location.href = approveLink.href;
        else
          $msgBox
            .html(
              `<p class='wplb-error'>${wplb_ajax.strings.paypalApproveMissing}</p>`
            )
            .css("color", "red");
      } else {
        $msgBox
          .html(
            `<p class='wplb-error'>${wplb_ajax.strings.paypalLinksMissing}</p>`
          )
          .css("color", "red");
      }
    }

    // --- Finalize any submission ---
    finalizeSubmission(data, finalData, $msgBox) {
      this.$.ajax({
        url: this.ajaxConfig.ajaxUrl,
        method: "POST",
        data: {
          action: "wplb_finalize_submission",
          post_id: data?.response?.save?.post_id,
          form_id: data?.response?.save?.form_id,
          form_type: data?.response?.save?.form_type,
          meta_key : data?.response?.save?.meta_key,
          nonce: this.ajaxConfig.nonce,
          final_result: finalData,
        },
        success: (resp) => {
          $msgBox
            .html(
              `<p class='wplb-success'>${wplb_ajax.strings.paymentSuccess}</p>`
            )
            .css("color", "green");
        },
        error: (err) => {
          $msgBox
            .html(
              `<p class='wplb-error'>${wplb_ajax.strings.somethingWentWrong}</p>`
            )
            .css("color", "red");
        },
      });
    }

    // --- External Form Handler ---
    handleExternalForm($form, formJson) {
      if (!Array.isArray(formJson) || formJson.length === 0) return;

      const submitButton = formJson.find(
        (f) => f.type === "button" && f.subtype === "submit"
      );
      if (!submitButton || !submitButton.value) return;

      $form.attr("action", submitButton.value).attr("method", "POST");
    }

    // --- File Upload Methods ---
    uploadFile(file, callback) {
      const formData = new FormData();
      formData.append("file", file);
      formData.append("nonce", this.ajaxConfig.nonce);

      this.$.ajax({
        url: `${this.ajaxConfig.ajaxUrl}?action=wplb_upload_file`,
        type: "POST",
        data: formData,
        contentType: false,
        processData: false,
        dataType: "json",
        success: callback,
        error: () =>
          callback({
            success: false,
            response: { error: wplb_ajax.strings.fileUploadFailed },
          }),
      });
    }

    getFileInputs($form) {
      return $form.find('input[type="file"]');
    }

    createUploadPromises($files) {
      const uploadPromises = [];

      $files.each((_, fileInput) => {
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) return;

        const filesArray = Array.from(fileInput.files);
        filesArray.forEach((file) => {
          const promise = new Promise((resolve, reject) => {
            this.uploadFile(file, (res) => {
              if (res.success) {
                resolve({
                  name: fileInput.name,
                  url: res?.data?.response?.file_url,
                });
              } else {
                reject(
                  res.response?.error || res.data?.message || "Unknown error"
                );
              }
            });
          });
          uploadPromises.push(promise);
        });
      });

      return uploadPromises;
    }

    processUploadResults(results, $msgBox) {
      const groupedFiles = {};
      let hasError = false;

      results.forEach((r) => {
        if (r.status === "fulfilled") {
          const { name, url } = r.value;
          if (!groupedFiles[name]) groupedFiles[name] = [];
          groupedFiles[name].push(url);
        } else {
          hasError = true;
          $msgBox
            .html(
              `<p class='wplb-error'>${wplb_ajax.strings.fileUploadFailed}: ${r.reason}</p>`
            )
            .css("color", "red");
        }
      });

      if (hasError) {
       throw Error(wplb_ajax.strings.fileUploadFailed);
      }

      return groupedFiles;
    }

    assignFileUrlsToData(data, groupedFiles) {
      Object.keys(groupedFiles).forEach((name) => {
        data[name] =
          groupedFiles[name].length === 1
            ? groupedFiles[name][0]
            : groupedFiles[name];
      });
      return data;
    }

    async handleFileUploads($form, data, $msgBox) {
      const $files = this.getFileInputs($form);
      const uploadPromises = this.createUploadPromises($files);

      if (uploadPromises && uploadPromises.length > 0) {
        const results = await Promise.allSettled(uploadPromises);
        const groupedFiles = this.processUploadResults(results, $msgBox);      
        data = this.assignFileUrlsToData(data, groupedFiles);
      }

      return data;
    }

  }
  return WPLBtUtils;
});
