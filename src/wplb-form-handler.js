(function (root, factory) {
  if (typeof module !== "undefined" && module.exports) {
    module.exports = factory(require("jquery"));
  } else {
    root.WPLBFormHandler = factory(root.jQuery);
  }
})(typeof window !== "undefined" ? window : this, function ($) {
  "use strict";

  class WPLBFormHandler {
    constructor($, stripeConfig, ajaxConfig) {
      this.$ = $;
      const stripeInstance =
        typeof Stripe !== "undefined" && stripeConfig?.publishableKey
          ? Stripe(stripeConfig.publishableKey)
          : null;

      this.Utils = new WPLBtUtils(stripeInstance, ajaxConfig, $);
      this.ajaxConfig = ajaxConfig;

      if (typeof window !== "undefined") {
        this.init();
      }
    }
    normalizeResponse(res = {}) {
      const rawData = res.data || res.response || {};

      // Try to extract message and error from nested `response` if exists
      const nested = rawData.response || {};
      const message = nested.message || rawData.message || res.message || "";
      const error = nested.error || rawData.error || res.error || null;
      const clientSecret =
        nested.client_secret ||
        rawData.client_secret ||
        rawData.api_result?.client_secret ||
        res.client_secret ||
        null;
      const fileUrl =
        nested.file_url || rawData.file_url || res.file_url || null;
      const redirectUrl =
        nested.redirect_url || rawData.redirect_url || res.redirect_url || null;
      return {
        success: res.success === true,
        message: error ? `${message} – ${error}` : message,
        error: error,
        data: rawData,
        clientSecret,
        fileUrl,
        redirectUrl,
      };
    }

    init() {
      this.$(".wp-block-wplb-form-builder").each((_, el) =>
        this.initForm(this.$(el))
      );
    }

    initForm($wrapper) {
      const formType = $wrapper.data("form-type") || "custom";
      let formJson = $wrapper.data("form-data") || "[]";
      const postId = $wrapper.data("post-id") || 0;
      const formId = $wrapper.data("form-id");

      try {
        if (typeof formJson === "string") formJson = JSON.parse(formJson);
        formJson = formJson.filter(
          (item) => item && typeof item === "object" && item.type
        );
        if (formJson.length === 0) throw new Error("No form data.");
      } catch (err) {
        return;
      }

      const isLoggedIn = !!(wplb_ajax?.current_user_id > 0);
      if (
        ["login", "register", "reset_password"].includes(formType) &&
        isLoggedIn
      )
        return;
      if (formType === "update_profile" && !isLoggedIn) return;

      const $form = this.$("<form>", {
        id: formId,
        class: "wplb-dynamic-form",
      }).appendTo($wrapper);
      const $msgBox = this.$("<div>", { class: "wplb-message" }).appendTo(
        $wrapper
      );

      $form.formRender({
        formData: formJson,
        i18n: {
          locale: wplb_ajax.strings?.locale || "en-US",
          location: wplb_ajax.plugin_url + "assets/lang/",
        },
      });

      if (formType === "stripe") this.Utils.initStripeCard($form, formId);
      if (formType === "external_form")
        this.Utils.handleExternalForm($form, formJson);

      $form.on("submit", async (event) => {
        if (formType !== "external_form") {
          event.preventDefault();
          $form.find("button[type='submit']").prop("disabled", true);
          try {
            await this.handleSubmit(
              $form,
              $msgBox,
              formType,
              postId,
              formJson,
              formId
            );
          } catch (err) {
            $msgBox
              .html(
                `<p class='wplb-error'>${wplb_ajax.strings.somethingWentWrong}</p>`
              )
              .css("color", "red");
            $form.find("button[type='submit']").prop("disabled", false);
          }
        }
      });
    }

    async handleSubmit($form, $msgBox, formType, postId, formData, formId) {
      let data = this.serializeForm($form);
      data.form_type = formType;
      data.form_id = formId;
      data.post_id = postId;
      data.nonce = this.ajaxConfig.nonce;
      data.action = this.getActionByType(formType);

      if (formData !== "custom") {
        data.form_data = JSON.stringify(formData);
      }

      $msgBox
        .html(`<p>${wplb_ajax.strings.submitting}</p>`)
        .css("color", "gray");

      try {
        data = await this.Utils.handleFileUploads($form, data, $msgBox);
      } catch (err) {
        $form.find("button[type='submit']").prop("disabled", false);
        return;
      }

      this.submitMainForm($form, data, $msgBox);
    }

    serializeForm($form) {
      const data = {};
      $form.serializeArray().forEach(({ name, value }) => {
        if (!data[name]) data[name] = value;
        else if (!Array.isArray(data[name])) data[name] = [data[name], value];
        else data[name].push(value);
      });
      return data;
    }

    getActionByType(type) {
      switch (type) {
        case "login":
          return "wplb_login";
        case "register":
          return "wplb_register";
        case "update_profile":
          return "wplb_update_profile";
        case "reset_password":
          return "wplb_reset_password";
        case "custom":
          return "wplb_custom_form";
        default:
          return "wplb_thirdparty_form";
      }
    }

    submitMainForm($form, data, $msgBox) {
      this.$.ajax({
        url: wplb_ajax.ajax_url,
        method: "POST",
        data: data,
        dataType: "json",
        success: (res) => {
          const normalized = this.normalizeResponse(res);
          if (normalized.success) {
            if (data.form_type === "stripe" && normalized.clientSecret) {
              this.Utils.handleStripePayment(
                $form,
                data,
                res,
                normalized.clientSecret,
                $msgBox
              );
            } else if (data.form_type === "paypal") {
              this.Utils.handlePayPalRedirect(data, res, $msgBox);
            } else {
              $msgBox
                .html(
                  `<p class='wplb-success'>${
                    normalized.message ||
                    wplb_ajax.strings.successMessageDefault
                  }</p>`
                )
                .css("color", "green");
              if (normalized.redirectUrl) {
                $msgBox.append(
                  `<p class='wplb-success'>${wplb_ajax.strings.redirecting}</p>`
                );
                setTimeout(() => {
                  window.location.href = normalized.redirectUrl;
                }, 1500);
              }
            }
          } else {
            // const err = normalized.error || normalized.message || "Unknown error";
            //  const err = normalized.message + " - " + normalized.error;
            $msgBox
              .html(
                `<p class='wplb-error'>${
                  normalized.message || wplb_ajax.strings.somethingWentWrong
                }</p>`
              )
              .css("color", "red");
          }
          $form.find("button[type='submit']").prop("disabled", false);
        },
        error: () => {
          $msgBox
            .html(
              `<p class='wplb-error'>${wplb_ajax.strings.somethingWentWrong}</p>`
            )
            .css("color", "red");
          $form.find("button[type='submit']").prop("disabled", false);
        },
      });
    }
  }

  if (typeof window !== "undefined" && typeof jQuery !== "undefined") {
    window.WPLBFormHandlerInstance = new WPLBFormHandler(
      jQuery,
      { publishableKey: (typeof wplb_stripe !== 'undefined' && wplb_stripe?.publishableKey) || null },
      { ajaxUrl: wplb_ajax.ajax_url, nonce: wplb_ajax.nonce }
    );
  }

  return WPLBFormHandler;
});
