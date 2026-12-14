/**
 * ============================================================
 *  Google Forms → Laravel CRM Lead Integration
 * ============================================================
 *
 *  HOW TO SET UP:
 *  ─────────────────────────────────────────────────────────
 *  1. Open your Google Form
 *  2. Click the ⠿ (3-dot) menu → Script editor
 *  3. Delete any existing code and paste this entire file
 *  4. Update CONFIG and set GOOGLE_FORM_WEBHOOK_SECRET in Project Settings → Script properties
 *  5. Save the script (Ctrl+S)
 *  6. Run → "setupTrigger" ONCE to install the trigger
 *     (Google will ask for permissions — allow them)
 *  7. Test by submitting your Google Form
 *
 *  That's it! Every new form submission will be sent to your CRM.
 * ============================================================
 */

// ─────────────────────────────────────────────────────────────
//  CONFIG  ← Edit these values to match your setup
// ─────────────────────────────────────────────────────────────

var CONFIG = {

  // Your CRM webhook URL
  // Format: https://yourdomain.com/api/webhooks/google-form
  CRM_WEBHOOK_URL: "https://yourdomain.com/api/webhooks/google-form",

  // Must match GOOGLE_FORM_WEBHOOK_SECRET in your .env file
  WEBHOOK_SECRET: PropertiesService.getScriptProperties().getProperty("GOOGLE_FORM_WEBHOOK_SECRET"),

  // The Google Form ID you set in your CRM Campaign admin panel
  // e.g. "logistics-leads-2026"
  CAMPAIGN_FORM_ID: "logistics-leads-2026",

  // ── Field Mapping ───────────────────────────────────────
  // Map your exact Google Form question text to CRM fields.
  // The key is EXACTLY what your form question says (case-sensitive).
  // The value is which CRM field to map it to.
  //
  // Supported CRM fields: full_name, phone, email, city, state, notes
  // Any unmapped questions go into the notes field automatically.
  FIELD_MAPPING: {
    "Full Name":    "full_name",
    "Phone Number": "phone",
    "Email":        "email",
    "City":         "city",
    "State":        "state",
  },

  // If true, all unmapped answers are appended to the notes field
  INCLUDE_EXTRA_IN_NOTES: true,

  // Log responses to the console (useful during testing)
  DEBUG: true,
};

// ─────────────────────────────────────────────────────────────
//  MAIN: Called automatically on every form submission
// ─────────────────────────────────────────────────────────────

function onFormSubmit(e) {
  try {
    var formResponse = e.response;
    var itemResponses = formResponse.getItemResponses();

    // Build a flat map of { "Question Title" => "Answer" }
    var answers = {};
    for (var i = 0; i < itemResponses.length; i++) {
      var item = itemResponses[i];
      var question = item.getItem().getTitle().trim();
      var answer   = item.getResponse();

      // Handle checkbox / grid answers (arrays)
      if (Array.isArray(answer)) {
        answer = answer.join(", ");
      }

      answers[question] = answer ? answer.toString().trim() : "";
    }

    if (CONFIG.DEBUG) {
      Logger.log("Raw form answers: " + JSON.stringify(answers));
    }

    // ── Map answers to CRM fields ────────────────────────
    var leadData = {
      secret:           CONFIG.WEBHOOK_SECRET,
      campaign_form_id: CONFIG.CAMPAIGN_FORM_ID,
      form_title:       FormApp.getActiveForm().getTitle(),
      submitted_at:     new Date().toISOString(),
    };

    var notesLines = [];
    var mappedQuestions = {};

    // Apply direct field mappings
    for (var question in CONFIG.FIELD_MAPPING) {
      if (answers.hasOwnProperty(question)) {
        var crmField = CONFIG.FIELD_MAPPING[question];
        leadData[crmField] = answers[question];
        mappedQuestions[question] = true;
      }
    }

    // Collect unmapped answers into notes
    if (CONFIG.INCLUDE_EXTRA_IN_NOTES) {
      for (var q in answers) {
        if (!mappedQuestions[q]) {
          notesLines.push(q + ": " + answers[q]);
        }
      }
    }

    if (notesLines.length > 0) {
      leadData["notes"] = notesLines.join("\n");
    }

    // ── Validate required fields ─────────────────────────
    if (!leadData["full_name"] || leadData["full_name"].trim() === "") {
      Logger.log("ERROR: full_name is missing from form response. Check your FIELD_MAPPING.");
      sendErrorEmail("Missing full_name in Google Form submission", JSON.stringify(answers, null, 2));
      return;
    }

    if (!leadData["phone"] || leadData["phone"].trim() === "") {
      Logger.log("ERROR: phone is missing from form response. Check your FIELD_MAPPING.");
      sendErrorEmail("Missing phone in Google Form submission", JSON.stringify(answers, null, 2));
      return;
    }

    if (CONFIG.DEBUG) {
      Logger.log("Sending to CRM: " + JSON.stringify(leadData));
    }

    // ── POST to Laravel CRM ──────────────────────────────
    var options = {
      method:             "post",
      contentType:        "application/json",
      payload:            JSON.stringify(leadData),
      muteHttpExceptions: true,   // Don't throw on 4xx/5xx – handle below
    };

    var response     = UrlFetchApp.fetch(CONFIG.CRM_WEBHOOK_URL, options);
    var responseCode = response.getResponseCode();
    var responseBody = response.getContentText();

    if (CONFIG.DEBUG) {
      Logger.log("CRM response [" + responseCode + "]: " + responseBody);
    }

    // ── Handle response ──────────────────────────────────
    if (responseCode === 201) {
      Logger.log("✅ Lead created successfully in CRM.");

    } else if (responseCode === 409) {
      Logger.log("⚠️  Duplicate lead (phone already exists in CRM). Skipping.");

    } else if (responseCode === 401) {
      Logger.log("❌ Unauthorized: Check your WEBHOOK_SECRET matches .env GOOGLE_FORM_WEBHOOK_SECRET");
      sendErrorEmail(
        "CRM Webhook Unauthorized",
        "Response: " + responseBody + "\n\nData sent:\n" + JSON.stringify(leadData, null, 2)
      );

    } else {
      Logger.log("❌ Unexpected CRM response [" + responseCode + "]: " + responseBody);
      sendErrorEmail(
        "CRM Webhook Error (HTTP " + responseCode + ")",
        "Response: " + responseBody + "\n\nData sent:\n" + JSON.stringify(leadData, null, 2)
      );
    }

  } catch (err) {
    Logger.log("❌ Script error: " + err.toString());
    sendErrorEmail("Google Form Script Error", err.toString());
  }
}

// ─────────────────────────────────────────────────────────────
//  SETUP: Run this ONCE manually to install the form trigger
// ─────────────────────────────────────────────────────────────

function setupTrigger() {
  // Remove any existing onFormSubmit triggers to avoid duplicates
  var triggers = ScriptApp.getProjectTriggers();
  for (var i = 0; i < triggers.length; i++) {
    if (triggers[i].getHandlerFunction() === "onFormSubmit") {
      ScriptApp.deleteTrigger(triggers[i]);
      Logger.log("Removed existing trigger.");
    }
  }

  // Install a fresh trigger
  ScriptApp.newTrigger("onFormSubmit")
    .forForm(FormApp.getActiveForm())
    .onFormSubmit()
    .create();

  Logger.log("✅ Trigger installed! Every new form submission will now be sent to your CRM.");
  Logger.log("Webhook URL: " + CONFIG.CRM_WEBHOOK_URL);
  Logger.log("Campaign Form ID: " + CONFIG.CAMPAIGN_FORM_ID);
}

// ─────────────────────────────────────────────────────────────
//  TEST: Run this to simulate a submission without a real form submit
// ─────────────────────────────────────────────────────────────

function testWebhook() {
  var testData = {
    secret:           CONFIG.WEBHOOK_SECRET,
    campaign_form_id: CONFIG.CAMPAIGN_FORM_ID,
    full_name:        "Test User",
    phone:            "9999999999",
    email:            "test@example.com",
    city:             "Chennai",
    state:            "Tamil Nadu",
    notes:            "This is a test submission from Google Apps Script",
    form_title:       "TEST",
    submitted_at:     new Date().toISOString(),
  };

  var options = {
    method:             "post",
    contentType:        "application/json",
    payload:            JSON.stringify(testData),
    muteHttpExceptions: true,
  };

  Logger.log("Sending test data: " + JSON.stringify(testData));

  var response     = UrlFetchApp.fetch(CONFIG.CRM_WEBHOOK_URL, options);
  var responseCode = response.getResponseCode();
  var responseBody = response.getContentText();

  Logger.log("Response [" + responseCode + "]: " + responseBody);

  if (responseCode === 201) {
    Logger.log("✅ Test SUCCESS - lead was created in CRM!");
  } else if (responseCode === 409) {
    Logger.log("⚠️  Test phone already exists (duplicate). Try a different phone in testData.");
  } else {
    Logger.log("❌ Test FAILED. Check the response above.");
  }
}

// ─────────────────────────────────────────────────────────────
//  HELPER: Send email alert on errors
// ─────────────────────────────────────────────────────────────

function sendErrorEmail(subject, body) {
  try {
    var email = Session.getActiveUser().getEmail();
    if (email) {
      MailApp.sendEmail({
        to:      email,
        subject: "[CRM Lead Error] " + subject,
        body:    body,
      });
      Logger.log("Error email sent to: " + email);
    }
  } catch (e) {
    Logger.log("Could not send error email: " + e.toString());
  }
}
