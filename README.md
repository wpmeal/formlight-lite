# FormLight – Lightweight WordPress Form Builder

[![YouTube Demo](https://img.youtube.com/vi/XeN_dRkHBpY/0.jpg)](https://youtu.be/XeN_dRkHBpY)

FormLight is a **lightweight, Gutenberg-native WordPress form builder** for building contact, login/registration, payment, booking, and custom forms — all without writing code. Optional addons integrate with Mailchimp, Stripe, PayPal, Google Sheets, and Zapier.

FormLight Lite is **fast, modular, and developer-friendly**, while FormLight Pro adds templates, email notifications, and integrations.

[Learn more & upgrade to Pro →](https://wpmeal.com/formlight)

<p align="center">
   <img src="assets/main.gif" alt="FormLight demo" width="900" />
</p>

---

## Features

- ✅ Gutenberg block for drag-and-drop form building with live preview
- ✅ AJAX-powered submissions for smooth UX
- ✅ Responsive design for all devices
- ✅ Customizable styling & validation
- ✅ Secure data handling & GDPR compliance
- ✅ Admin settings panel
- ✅ Entries management (view, delete, export CSV)
- 🔥 Pro Addons: Mailchimp, Stripe, PayPal, Google Sheets, Zapier, and pre-built templates

---

Feature highlights:

![Feature highlights](assets/formlight_features.png)


## Installation

1. Clone or download this repository
2. Upload the `formlight` folder to your WordPress `/wp-content/plugins/` directory
3. Activate the plugin from the WordPress Plugins menu
4. Add the **FormLight block** to any page or post in Gutenberg
5. Configure settings and publish your form

---

## Usage

### Create a form
- Add the FormLight block to a page or post
- Configure fields using the block toolbar
- Preview changes live
- Publish the page

### Manage entries
- Go to `FormLight → FormLight Entries` in the WordPress admin
- View, filter, delete, or export entries as CSV

---

## Pro Addons & Integrations

FormLight Pro adds:

- Pre-built templates: Contact, Booking, Survey, Support, Job Application, Event Registration, Lead Capture, Feedback, Appointment
- Email notifications
- Integrations: Mailchimp, Stripe, PayPal, Google Sheets, Zapier

[See full Pro features →](https://wpmeal.com/formlight)

---

## Screenshots

FormLight Builder in Gutenberg:

![FormLight Builder](assets/formlight_block_gutenburg.png)

Entries Dashboard:

![Entries Dashboard](assets/formlight_entries.png)

Pre-built Templates (Pro):

![Templates](assets/formlight_templates.png)

Addons (Pro):

![Templates](assets/formlight_addons.png)


Thanks — I updated the README to reference the screenshots you added in `assets/`.

---

## FAQ

**Does it work in Gutenberg?**  
Yes, fully Gutenberg-native.

**Do I need coding skills?**  
No — forms are built visually.

**Is it lightweight?**  
Yes — optimized for speed and performance.

**Where are submissions stored?**  
In WordPress admin under FormLight → FormLight Entries.

**Does it support payments?**  
Yes, via Stripe & PayPal in Pro.

**Is it GDPR-compliant?**  
Yes, using WordPress security standards.

**Can I develop addons?**  
Yes — see [Addon Development Guide](https://github.com/wpmeal/formlight-addon-example.git)

---

## External Services

FormLight Lite communicates with the following services:

1. **Pro Upgrade Notice**  
   - URL: `https://wpmeal.com/formlight/wplb.json`  
   - Purpose: Shows a dismissible notice about Pro features in admin  
   - Data sent: WordPress version, PHP version, plugin version (HTTP headers only)

2. **Addons Store**  
   - URL: `https://wpmeal.com/formlight/formlight-addons.json`  
   - Purpose: Retrieves list of available Pro addons for admin display  
   - Data sent: Standard HTTP request headers only  

No personal data is collected; only server logs are recorded as standard web server operations.

---

## Changelog

### 1.0.8
- Updated title and description

### 1.0.7
- Upgraded TinyMCE and Quill.js for security and support
- Streamlined updater class

### 1.0.6
- Added External Services documentation

### 1.0.5
- Removed CDN, all assets bundled locally

### 1.0.0
- Initial Lite release with Gutenberg block, AJAX submissions, entries management, and responsive design

---

## Credits

- jQuery formBuilder (MIT) – [https://formbuilder.online/](https://formbuilder.online/)  
- mi18n (MIT) – [https://github.com/Draggable/mi18n](https://github.com/Draggable/mi18n)  
- Bootstrap CSS (MIT) – [https://getbootstrap.com/](https://getbootstrap.com/)  

All libraries are GPL-compatible.

---

## License

FormLight is licensed under **GPL v2 or later**. See [LICENSE](LICENSE) for details.

---

## Support

Email: support@wpmeal.com  
Documentation: [https://wpmeal.com/formlight/formlight-doc.html](https://wpmeal.com/formlight/formlight-doc.html)
