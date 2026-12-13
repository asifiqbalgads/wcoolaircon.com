/* W COOL AIRCON — runtime configuration
   Set FORM_ENDPOINT to a real HTTPS endpoint that accepts JSON POSTs
   (name, phone, service, description) to enable direct form submission.
   Leave empty ('') to hand every enquiry to WhatsApp instead — the form
   never shows a fake success message. */
window.WCOOL_CONFIG = {
  FORM_ENDPOINT: ''
};
