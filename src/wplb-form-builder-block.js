/* global wp, jQuery */
"use strict";

const { registerBlockType } = wp.blocks;
const { createElement, useEffect, useRef, useState } = wp.element;
// No longer using wp.components for selects
const { strings } = wplb_ajax;

function generateUniqueFormId(prefix = "wplb-form-") {
  const timestamp = Date.now().toString(36);
  const randomPart = Math.random().toString(36).substring(2, 8);
  return prefix + timestamp + "-" + randomPart;
}

registerBlockType("wplb/form-builder", {
  title: "FormLight",
  icon: "feedback",
  category: "widgets",
  description: strings.description,
  attributes: {
    formData: { type: "string", default: "[]" },
    formType: { type: "string", default: "custom" },
    formId: { type: "string", default: "0" },
    className: { type: "string", default: "" },
    anchor: { type: "string", default: "" },
    align: { type: "string", default: "" },
    backgroundColor: { type: "string" },
    textColor: { type: "string" },
    gradient: { type: "string" },
    style: { type: "object" },
    lock: { type: "object" },
  },

  edit: ({ attributes, setAttributes }) => {
    const { formType, formData, formId, align } = attributes;
    const containerRef = useRef(null);
    const previewRef = useRef(null);
    const managerRef = useRef(null);
    const flexRef = useRef(null);
    const [templateOptions, setTemplateOptions] = useState([]);
    const [initial, setInitial] = useState(true);
    // Get Gutenberg preview device type
    const deviceType = WPLBFormBuilderManager.getDeviceType();
    const isSiteEditor = !!wp.data.select("core/edit-site");
    const isWidgetsEditor = !!wp.data.select("core/edit-widgets");
    const isPreviewOnlyMode = deviceType !== "Desktop" || isSiteEditor || isWidgetsEditor;

    useEffect(() => {
      if (!isPreviewOnlyMode) return;
      if (!previewRef.current) return;

      const manager =
        managerRef.current ||
        new WPLBFormBuilderManager(
          wplb_ajax.plugin_url,
          wplb_ajax.rest_url,
          setAttributes,
          null,
          previewRef
        );

      const dataToUse = formData && formData !== "[]" ? formData : "[]";
      manager.refreshFormPreviewV2(dataToUse);
    }, [formData, isPreviewOnlyMode]);

    // Generate unique formId on first load
    useEffect(() => {
      if (formId === "0") {
        setAttributes({ formId: generateUniqueFormId() });
      }
    }, [formId, setAttributes]);

    // Handle narrow container shift
    useEffect(() => {
      if (!flexRef.current) return;
      const observer = new ResizeObserver(entries => {
        entries.forEach(entry => {
          const width = entry.contentRect.width;
          const shouldColumn = width < 600 || ['left', 'right'].includes(align);
          flexRef.current.style.flexDirection = shouldColumn ? 'column' : 'row';
        });
      });
      observer.observe(flexRef.current);
      return () => observer.disconnect();
    }, [align]);

    // Initialize FormBuilder manager **only on desktop and post editor**
    useEffect(() => {
      if (isPreviewOnlyMode) return; // skip in mobile/tablet preview, site editor, or widgets editor
      if (managerRef.current) return;

      managerRef.current = new WPLBFormBuilderManager(
        wplb_ajax.plugin_url,
        wplb_ajax.rest_url,
        setAttributes,
        containerRef,
        previewRef
      );

      managerRef.current.loadDefinitions().then(() => {
        setTemplateOptions(managerRef.current.getTemplateOptions());

        const fields = managerRef.current.getFieldsByType(formType);
        const dataToUse =
          formData && formData !== "[]" ? formData : JSON.stringify(fields);

        managerRef.current.initFormBuilder(dataToUse);
        setInitial(false);
      });
}, [align]);

    // Update FormBuilder when formType changes
    useEffect(() => {
      if (!managerRef.current || initial){
        return;
      }
      const fields = managerRef.current.getFieldsByType(formType);
      managerRef.current.initFormBuilder(fields);
    }, [formType]);

    // Handle template selection
    const onTemplateChange = (templateKey) => {
      if (!managerRef.current) return;

      const templateFields = managerRef.current.getTemplateByKey(templateKey);
      const typeFields = managerRef.current.getFieldsByType(formType);
       const mergedFields = [...typeFields, ...templateFields];
      managerRef.current.initFormBuilder(JSON.stringify(mergedFields));
    };

    return createElement(
      "div",
      { className: "wplb-flex-container", ref: flexRef },

      // LEFT PANEL: only desktop
      !isPreviewOnlyMode &&
        createElement(
          "div",
          { className: "wplb-left-panel" },
          createElement("div", { className: "mb-3" },
            createElement("select", {
              className: "form-select",
              value: formType,
              onChange: (event) => {
                setAttributes({
                  formType: event.target.value,
                  formId: generateUniqueFormId(),
                });
              }
            },
              (managerRef.current?.types ? Object.keys(managerRef.current.types).map(key => ({ value: key, label: managerRef.current.types[key] })) : []).map(option =>
                createElement("option", {
                  key: option.value,
                  value: option.value
                }, option.label)
              )
            )
          ),
          ["custom", "external_form"].includes(formType) &&
            createElement("div", { className: "mb-3" },
              createElement("select", {
                className: "form-select",
                onChange: (event) => onTemplateChange(event.target.value)
              },
                createElement("option", { value: "" }, "Select Template"),
                [
                  { value: "", label: strings.none || "None" },
                  ...templateOptions
                ].map(option =>
                  createElement("option", {
                    key: option.value,
                    value: option.value
                  }, option.label)
                )
              )
            ),
          createElement("div", {
            ref: containerRef,
            className: "wplb-fb-inner",
          })
        ),

      // RIGHT PANEL: always render, even in mobile/tablet preview
      createElement(
        "div",
        {
          className: "wplb-right-panel"
        },
        createElement("h4", null, strings.form_preview || "Form Preview"),
        isPreviewOnlyMode &&
      createElement(
        "div",
        {
          className: "wplb-preview-notice"
        },
        isSiteEditor
          ? strings.site_editor_notice || "🚫 Not editable here. Edit this block in a post or page editor."
          : isWidgetsEditor
            ? strings.widgets_editor_notice || "🚫 This block is not available in the widgets editor."
            : strings.mobile_preview_notice || "📱 Tablet/Mobile Preview Mode - Desktop required to edit forms"
      ),
        createElement(
          "div",
          { className: "wplb-preview-inner", ref: previewRef },
          createElement(
            "div",
            { className: "wplb-preview-placeholder" },
            strings.preview_placeholder ||
                  "Select a Form Type or Template to see live preview"
          )
        )
      )
    );
  // );
  },

  save: () => null,
});
