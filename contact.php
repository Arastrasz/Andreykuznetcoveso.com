<?php
require_once __DIR__ . '/config/db.php';
$user = requireAuth(); // Must be logged in to contact

$pageTitle = 'Contact Andrey — ' . SITE_NAME;
$pageDesc = 'Send a message to Andrey.';
$extraCss = '
    .contact-container { max-width:620px; margin:2rem auto; padding:0 1.5rem; }
    .cat-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:0.75rem; margin-bottom:2rem; }
    .cat-card { text-align:center; padding:1.5rem 0.75rem; background:rgba(12,12,16,0.6); border:1px solid var(--border-card); cursor:pointer; transition:all 0.3s ease; }
    .cat-card:hover { border-color:rgba(160,160,170,0.2); transform:translateY(-2px); }
    .cat-card.selected { border-color:rgba(160,160,170,0.4); background:rgba(160,160,170,0.03); }
    .cat-card__icon { font-size:1.8rem; display:block; margin-bottom:0.5rem; }
    .cat-card__label { font-family:var(--font-label); font-size:0.6rem; letter-spacing:0.2em; text-transform:uppercase; color:var(--text-secondary); }
    .contact-form { display:none; }
    .contact-form.active { display:block; }
    .vc-section { background:rgba(12,12,16,0.5); border:1px solid var(--border-card); padding:1.5rem; margin-bottom:1.5rem; }
    .vc-note { font-family:var(--font-body); font-size:1rem; color:var(--text-dim); line-height:1.75; font-style:italic; margin:0.5rem 0; }
    .vc-notes-box { background:rgba(18,19,26,0.6); border:1px solid var(--border-card); padding:1.5rem; margin-top:1.5rem; }
    .vc-notes-box h4 { font-family:var(--font-label); font-size:0.65rem; letter-spacing:0.25em; text-transform:uppercase; color:var(--text-secondary); margin-bottom:0.85rem; }
    .vc-notes-box li { font-family:var(--font-body); font-size:1rem; color:var(--text-dim); line-height:1.9; padding-left:0.5rem; }
    .vc-example { background:rgba(12,12,16,0.4); border-left:2px solid var(--border-card); padding:1.25rem 1.5rem; margin-top:1.5rem; }
    .vc-example__title { font-family:var(--font-label); font-size:0.6rem; letter-spacing:0.2em; text-transform:uppercase; color:var(--text-dim); margin-bottom:0.5rem; }
    .vc-example p { font-family:var(--font-body); color:var(--text-secondary); font-size:1.05rem; line-height:1.75; font-style:italic; }
    .inline-radio { display:flex; gap:1.25rem; margin-top:0.5rem; }
    .inline-radio label { display:flex; align-items:center; gap:0.4rem; font-family:var(--font-body); color:var(--text-secondary); font-size:1.05rem; cursor:pointer; }
    .inline-radio input[type="radio"], .inline-radio input[type="checkbox"] { accent-color:var(--text-secondary); width:16px; height:16px; }
    .success-screen { display:none; text-align:center; padding:3rem 1rem; }
    .success-screen.active { display:block; }
    .success-icon { font-size:3.5rem; color:var(--text-secondary); margin-bottom:1rem; }
';
include __DIR__ . '/includes/header.php';
?>

    <div class="page-content">
      <div class="contact-container">
        <div style="text-align:center; margin-bottom:2rem;">
          <div class="divider"><span>◆ — ◇ — ◆</span></div>
          <h1 class="section-title" style="font-size:clamp(1.3rem,2.5vw,1.7rem);">Contact Andrey</h1>
          <div class="divider"><span>◇ — ◆ — ◇</span></div>
          <p style="font-family:var(--font-body); color:var(--text-dim); font-style:italic; margin-top:0.75rem; font-size:1.1rem;">Choose a category to begin.</p>
        </div>

        <div id="formMessages"></div>

        <!-- Step 1: Category selection -->
        <div id="catSelection">
          <div class="cat-cards">
            <div class="cat-card" data-cat="review">
              <span class="cat-card__icon">☙</span>
              <span class="cat-card__label">Review</span>
            </div>
            <div class="cat-card" data-cat="problem">
              <span class="cat-card__icon">⚠</span>
              <span class="cat-card__label">Problem</span>
            </div>
            <div class="cat-card" data-cat="visual_creation">
              <span class="cat-card__icon">✦</span>
              <span class="cat-card__label">Visual Creation</span>
            </div>
            <div class="cat-card" data-cat="collaboration">
              <span class="cat-card__icon">◇</span>
              <span class="cat-card__label">Collaboration</span>
            </div>
            <div class="cat-card" data-cat="other">
              <span class="cat-card__icon">◆</span>
              <span class="cat-card__label">Other</span>
            </div>
          </div>
        </div>

        <!-- Step 2: Standard message form (all categories except visual_creation) -->
        <div class="contact-form" id="standardForm">
          <form id="messageForm">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="send">
            <input type="hidden" name="category" id="formCategory" value="">
            <div class="form-group">
              <label class="form-label">Subject</label>
              <input type="text" name="subject" class="form-input" required minlength="3" maxlength="255">
            </div>
            <div class="form-group">
              <label class="form-label">Message</label>
              <div class="rte-toolbar" id="rteToolbar">
                <button type="button" class="rte-btn" data-cmd="bold" title="Bold"><strong>B</strong></button>
                <button type="button" class="rte-btn" data-cmd="italic" title="Italic"><em>I</em></button>
                <button type="button" class="rte-btn" data-cmd="underline" title="Underline"><u>U</u></button>
                <button type="button" class="rte-btn" data-cmd="insertUnorderedList" title="List">• List</button>
              </div>
              <div class="rte-editor" id="rteEditor" contenteditable="true"></div>
              <input type="hidden" name="content" id="contentHidden">
            </div>
            <div style="text-align:center; margin-top:2rem;">
              <button type="button" class="btn" onclick="resetForm()" style="margin-right:1rem;">← Back</button>
              <button type="submit" class="btn btn--primary">Send Message →</button>
            </div>
          </form>
        </div>

        <!-- Step 2b: Visual Creation form (simplified — only essential fields) -->
        <div class="contact-form" id="vcForm">
          <form id="vcMessageForm">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="send">
            <input type="hidden" name="category" value="visual_creation">

            <div class="vc-section">
              <p style="font-family:var(--font-body); color:var(--text-secondary); font-size:1.1rem; line-height:1.75;">
                Recording and editing takes time, so please specify all your wishes upfront. The more detail you provide, the better the result will be.
              </p>
            </div>

            <div class="form-group">
              <label class="form-label">Subject</label>
              <input type="text" name="subject" class="form-input" value="Visual Creation Request" required>
            </div>

            <div class="form-group">
              <label class="form-label">Server *</label>
              <div class="inline-radio">
                <label><input type="radio" name="vc_server" value="PC-EU" checked> PC-EU</label>
                <label><input type="radio" name="vc_server" value="PC-NA"> PC-NA</label>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">In-Game @Handle *</label>
              <input type="text" name="vc_handle" class="form-input" required placeholder="@username" value="<?= e($user['game_id'] ?? '') ?>">
            </div>

            <div class="form-group">
              <label class="form-label">House Name *</label>
              <input type="text" name="vc_house" class="form-input" required placeholder="e.g. Autumn's Gate, Grand Psijic Villa">
            </div>

            <div class="form-group">
              <label class="form-label">Additional Details & Wishes</label>
              <div class="rte-toolbar" id="vcRteToolbar">
                <button type="button" class="rte-btn" data-cmd="bold"><strong>B</strong></button>
                <button type="button" class="rte-btn" data-cmd="italic"><em>I</em></button>
              </div>
              <div class="rte-editor" id="vcRteEditor" contenteditable="true" style="min-height:100px;"></div>
              <input type="hidden" name="content" id="vcContentHidden">
              <p style="font-family:var(--font-body); color:var(--text-dim); font-size:0.9rem; margin-top:0.5rem; font-style:italic;">
                Anything specific — camera angle, areas to capture, whether you have a secret room, preferred time of day, reshade preferences, etc.
              </p>
            </div>

            <div class="vc-notes-box">
              <h4>Important Notes</h4>
              <ul style="list-style:none;">
                <li>· Available for <strong style="color:var(--text-secondary);">PC-EU</strong> and <strong style="color:var(--text-secondary);">PC-NA</strong> only</li>
                <li>· Custom EHT effects, labels, and triggers are not supported</li>
                <li>· If you need a specific time of day — use Time of Day Control furnishings</li>
                <li>· Weather control should be set in advance</li>
                <li>· A mild reshade is used by default (you can request it disabled)</li>
                <li>· Please credit when posting: <strong style="color:var(--text-secondary);">GIF by kitsun.dark</strong></li>
                <li>· No limit on requests — but one GIF per message, one house per message</li>
                <li>· Turnaround: usually 1–2 days, up to a week</li>
                <li>· This service is <strong style="color:var(--text-secondary);">completely free</strong></li>
              </ul>
            </div>

            <div class="vc-example">
              <div class="vc-example__title">Example Request</div>
              <p>"Hey Vaelarn! I'd love a house card or visual overview for my PC/EU Autumn's Gate, @kitsun.dark. Could you please do an amazing quality house card/overview? I'm also really proud of my bee houses — please get those too. Thank you!"</p>
            </div>

            <div style="text-align:center; margin-top:2rem;">
              <button type="button" class="btn" onclick="resetForm()" style="margin-right:1rem;">← Back</button>
              <button type="submit" class="btn btn--primary">Submit Request →</button>
            </div>
          </form>
        </div>

        <!-- Success screen -->
        <div class="success-screen" id="successScreen">
          <div class="success-icon">✓</div>
          <h2 style="font-family:var(--font-display); font-size:1.4rem; color:var(--text-primary); margin-bottom:0.75rem;">Message Sent</h2>
          <p style="font-family:var(--font-body); color:var(--text-secondary); font-style:italic; font-size:1.1rem;">Your message has been delivered. You can track the conversation in your Cabinet.</p>
          <div style="margin-top:2rem;">
            <a href="cabinet" class="btn btn--primary">Open Cabinet →</a>
          </div>
        </div>

      </div>
    </div>

<?php
$csrfToken = csrfToken();
$extraJs = '<script>
document.addEventListener("DOMContentLoaded", () => {
  const csrf = "' . $csrfToken . '";

  // --- Category selection (progressive reveal) ---
  document.querySelectorAll(".cat-card").forEach(card => {
    card.addEventListener("click", () => {
      document.querySelectorAll(".cat-card").forEach(c => c.classList.remove("selected"));
      card.classList.add("selected");
      const cat = card.dataset.cat;

      // Hide all forms
      document.querySelectorAll(".contact-form").forEach(f => f.classList.remove("active"));
      document.getElementById("successScreen").classList.remove("active");

      if (cat === "visual_creation") {
        document.getElementById("vcForm").classList.add("active");
      } else {
        document.getElementById("formCategory").value = cat;
        document.getElementById("standardForm").classList.add("active");
      }
    });
  });

  // --- Rich text editor ---
  document.querySelectorAll(".rte-toolbar .rte-btn").forEach(btn => {
    btn.addEventListener("click", e => {
      e.preventDefault();
      document.execCommand(btn.dataset.cmd, false, null);
    });
  });

  // --- Standard form submit ---
  document.getElementById("messageForm")?.addEventListener("submit", async e => {
    e.preventDefault();
    document.getElementById("contentHidden").value = document.getElementById("rteEditor").innerHTML;
    const fd = new FormData(e.target);
    await sendMessage(fd);
  });

  // --- Visual creation form submit ---
  document.getElementById("vcMessageForm")?.addEventListener("submit", async e => {
    e.preventDefault();
    const form = e.target;
    const fd = new FormData(form);
    const editor = document.getElementById("vcRteEditor");

    // Build structured content from VC fields + free text
    let text = "<p><strong>Visual Creation Request</strong></p>";
    text += "<p>Server: " + (fd.get("vc_server") || "PC-EU") + "</p>";
    text += "<p>Handle: " + (fd.get("vc_handle") || "") + "</p>";
    text += "<p>House: " + (fd.get("vc_house") || "") + "</p>";
    if (editor.innerHTML.trim()) {
      text += "<p><strong>Details:</strong></p>" + editor.innerHTML;
    }
    document.getElementById("vcContentHidden").value = text;

    await sendMessage(fd);
  });

  async function sendMessage(fd) {
    const msg = document.getElementById("formMessages");
    try {
      const res = await fetch("api/message.php", { method: "POST", body: fd, headers: { "X-Requested-With": "XMLHttpRequest" } });
      const data = await res.json();
      if (data.success) {
        document.querySelectorAll(".contact-form, #catSelection").forEach(el => {
          el.classList.remove("active");
          if (el.id === "catSelection") el.style.display = "none";
        });
        document.getElementById("successScreen").classList.add("active");
      } else {
        msg.innerHTML = `<div class="alert alert--error">${data.error || data.errors?.join("<br>") || "Failed to send."}</div>`;
      }
    } catch (err) {
      msg.innerHTML = "<div class=\"alert alert--error\">Connection error.</div>";
    }
  }
});

function resetForm() {
  document.querySelectorAll(".contact-form").forEach(f => f.classList.remove("active"));
  document.querySelectorAll(".cat-card").forEach(c => c.classList.remove("selected"));
  document.getElementById("catSelection").style.display = "";
}
</script>';
include __DIR__ . '/includes/footer.php';
?>
