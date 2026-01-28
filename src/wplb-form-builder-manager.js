// src/wplb-form-builder-manager.js

(function
  (root, factory) {
  if (typeof module !== "undefined" && module.exports) {
    // Node / Jest
    module.exports = factory(require("jquery"));
  } else {
    // Browser
    root.WPLBFormBuilderManager = factory(root.jQuery);
  }
})(typeof window !== "undefined" ? window : this, function ($) {
  'use strict';

  class WPLBFormBuilderManager {
    constructor(pluginUrl, restUrl, setAttributes, containerRef, previewRef) {
      this.pluginUrl = pluginUrl;
      this.restUrl = restUrl;
      this.setAttributes = setAttributes;
      this.containerRef = containerRef;
      this.previewRef = previewRef;
      this.types = {};
      this.fields = {};
      this.templates = {};
    }

    // --- Device Type Detection ---
    static getDeviceType() {
      const getDeviceTypeFromStore = (store) => {
        if (!store) return null;
        if (typeof store.getDeviceType === "function") return store.getDeviceType();
        if (typeof store.__experimentalGetPreviewDeviceType === "function") return store.__experimentalGetPreviewDeviceType();
        if (store.getDeviceType) return store.getDeviceType;
        return null;
      };

      let deviceType = "Desktop";
      let source = "";

      // Try core/edit-post first
      const editPostStore = wp.data.select("core/edit-post");
      const editPostDeviceType = getDeviceTypeFromStore(editPostStore);
      if (editPostDeviceType) {
        deviceType = editPostDeviceType;
        source = "core/edit-post";
      } else {
        // Fallback to core/editor
        const editorStore = wp.data.select("core/editor");
        const editorDeviceType = getDeviceTypeFromStore(editorStore);
        if (editorDeviceType) {
          deviceType = editorDeviceType;
          source = "core/editor";
        }
      }
      return deviceType;
    }

    async loadDefinitions() {
      try {
        const builtIn = WPLBManagerStrings?.translations?.definitions || {};
        const templates = WPLBManagerStrings?.translations?.templates || {};
        const addons = WPLBManagerStrings?.translations?.addons || {};

        const addonFields = {};
        const addonTypes = {};
        Object.keys(addons).forEach(slug => {
          const addon = addons[slug];
          if (addon.fields) addonFields[addon.form_type] = addon.fields;
          addonTypes[addon.form_type] = addon.form_type;
        });

        this.types = { ...(builtIn.types || {}), ...addonTypes };
        this.fields = Object.keys({ ...(builtIn.fields || {}), ...addonFields }).reduce((acc, type) => {
          const combined = [...(builtIn.fields?.[type] || []), ...(addonFields[type] || [])];
          acc[type] = combined.filter(f => f && typeof f === 'object' && f.type);
          return acc;
        }, {});
        this.templates = Object.keys(templates).reduce((acc, key) => {
          acc[key] = (templates[key] || []).filter(f => f && typeof f === 'object' && f.type);
          return acc;
        }, {});

        return { types: this.types, fields: this.fields, templates: this.templates };
      } catch (err) {
        this.types = {};
        this.fields = {};
        this.templates = {};
        return { types: {}, fields: {}, templates: {} };
      }
    }

    getTemplateOptions() {
      if (!this.templates) return [];
      return Object.keys(this.templates).map(key => {
        const form = this.templates[key];
        const headerField = Array.isArray(form) ? form.find(f => f.type === "header") : null;
        const label = headerField?.label || key.replace(/_/g, " ").replace(/\b\w/g, c => c.toUpperCase());
        return { value: key, label };
      });
    }

    getTemplateByKey(key) {
      return (this.templates[key] || []).filter(f => f && typeof f === 'object' && f.type);
    }


    refreshFormPreview(formData) {
      const $container = jQuery(this.containerRef.current);
      const $preview = jQuery(this.previewRef.current);

      if (!$container.length || !$container.data("formBuilderInstance")) return;

      formData = formData ?? $container.formBuilder("getData", "json");
      formData = Array.isArray(formData) ? formData : JSON.parse(formData || "[]");
      formData = formData.filter(item => item && typeof item === 'object' && item.type);
      this.setAttributes({ formData: JSON.stringify(formData) });

      if (formData.length === 0) {
        $preview.html(`<div calss="wplb-preview-placeholder">${WPLBManagerStrings?.previewPlaceholder || "Select a Form Type or Template to see live preview"}</div>`);
        return;
      }

      try {
        $preview.formRender({
          formData,
          i18n: {
            locale: WPLBManagerStrings?.locale || "en-US",
            location: this.pluginUrl + "assets/lang/"
          }
        });
      } catch (err) {
        return;
      }
    }

    cleanupFormBuilder() {
      const $container = jQuery(this.containerRef.current);
      const $preview = jQuery(this.previewRef.current);

      const observer = $container.data("formBuilderObserver");
      if (observer) {
        observer.disconnect();
        $container.removeData("formBuilderObserver");
      }

      const fbInstance = $container.data("formBuilderInstance");
      if (fbInstance) {
        $container.formBuilder("destroy");
        $container.removeData("formBuilderInstance");
      }

      $container.empty();
      $preview.html(`<div calss="wplb-preview-placeholder">${WPLBManagerStrings?.previewPlaceholder || "Select a Form Type or Template to see live preview"}</div>`);
    }

    initFormBuilder(formData) {
      const $container = jQuery(this.containerRef.current);
      this.cleanupFormBuilder();

      let fbData = [];
      if (typeof formData === "string") {
        try { fbData = JSON.parse(formData); if (!Array.isArray(fbData)) fbData = []; } catch { fbData = []; }
      } else if (Array.isArray(formData)) fbData = formData;

      fbData = fbData.filter(item => item && typeof item === 'object' && item.type);

      const fbInstance = $container.formBuilder({
        formData: fbData,
        showActionButtons: false,
        controlOrder: ["label", "type", "required"],
        disabledAttrs: ["access"],
        i18n: { locale: WPLBManagerStrings?.locale || "en-US", location: this.pluginUrl + "assets/lang/" }
      });

      $container.data("formBuilderInstance", fbInstance);

      fbInstance.promise?.then(() => {
        this.refreshFormPreview(fbData);
        const observer = new MutationObserver(() => { this.refreshFormPreview(); });
        observer.observe($container[0], { childList: true, subtree: true });
        $container.data("formBuilderObserver", observer);
      });
    }

    getFieldsByType(type) {
      return (this.fields[type] || this.fields["custom"] || []).filter(f => f && typeof f === 'object' && f.type);
    }

    refreshFormPreviewV2(formData) {
      const $preview = jQuery(this.previewRef.current);

      // Parse formData
      let data = formData;
      if (typeof data === "string") {
        try {
          data = JSON.parse(data);
        } catch {
          data = [];
        }
      }

      data = data.filter(item => item && typeof item === 'object' && item.type);

      // Save attributes
      this.setAttributes({ formData: JSON.stringify(data) });

      // Empty form placeholder
      if (!data || !data.length) {
        $preview.html(
          `<div class="wplb-preview-placeholder">${WPLBManagerStrings?.previewPlaceholder ||
          "Select a Form Type or Template to see live preview"
          }</div>`
        );
        return;
      }

      // Render preview using formRender even if FormBuilder not initialized
      try {
        const tempDiv = jQuery('<div></div>');
        tempDiv.formRender({
          formData: data,
          i18n: {
            locale: WPLBManagerStrings?.locale || "en-US",
            location: this.pluginUrl + "assets/lang/",
          },
        });
        $preview.off().removeData().empty().html(tempDiv.html());
      } catch (err) {
        return;
      }
    }

  }

  return WPLBFormBuilderManager;
});
