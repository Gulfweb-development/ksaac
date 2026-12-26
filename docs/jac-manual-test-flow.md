# JAC manual test flow — researcher, editor, reviewer

A click-by-click checklist for testing the Journal of Arab Children (JAC) research workflow by hand,
end to end, across the two apps:

- **JAC site** (`jac.test`, the `D:\Projects\jac` app): where researchers register, submit and track.
- **Admin** (`ksaac.test/admin`, this app): where editors and reviewers work.

Both apps share one database, so what you do in one shows up in the other straight away.

## Before you start

| Need | How |
|---|---|
| Emails you can read | Set `MAIL_MAILER` to Herd's mail catcher / Mailpit in **both** `.env` files, or leave `MAIL_MAILER=log` and read `storage/logs/laravel.log` in each app. |
| Journal email | Admin → JAC → **Website settings** → Contact details → Email. Editor alerts (new researcher, new paper) go here. |
| An editor account | An admin with the `super_admin` or `journal_editor` role. |
| Two reviewer accounts | Admin → Settings → **Admins** → create two admins (Reviewer A, Reviewer B) with the **reviewer** role. A third one (Reviewer C) lets you test the tie-breaker. |
| Two browsers | One normal window for the researcher, a private window for the admin, so the sign-ins do not clash. |

Use a fresh researcher email each run (for example `test+1@yourdomain`).

## Status map

`Received → Initial check → Under review → Revisions requested ↺ → Accepted → Published`,
with `Rejected` and `Withdrawn` as end states. Editors never type a status: each button below moves it
one step, and the researcher gets an email at every change.

---

## Part 1 — Researcher: account and approval

| # | Do (JAC site) | Expect |
|---|---|---|
| 1.1 | Open `jac.test` → top bar **Researcher sign in** → **Create an account**. Fill name, email, password (8+ characters). | Signed in and sent to **Submit research**. The form is replaced by **"Your account is awaiting approval"**. |
| 1.2 | Open **Track Research** (`/track`). | Same amber "awaiting approval" notice; "You have not submitted any research yet." |
| 1.3 | Check the journal mailbox. | **"New researcher awaiting approval: <name>"** with a **Review researchers** button. |
| 1.4 | Register again with the same email. | Error: an account with this email already exists. |
| 1.5 | Repeat 1.1 on `/en/register`. | Same flow in English; the user's language is saved as `en`. |

## Part 2 — Editor: approve the researcher

| # | Do (Admin) | Expect |
|---|---|---|
| 2.1 | Sidebar **Shared → Users**. | A yellow number badge on Users = researchers waiting. |
| 2.2 | Filter **Account → Awaiting approval**. | Only the new researcher(s), with an **Awaiting approval** badge. |
| 2.3 | Row action **Approve** → confirm. | Badge turns **Approved**; the Approve button disappears; the sidebar badge drops by one. |
| 2.4 | Researcher's mailbox. | **"Your Journal of Arab Children account is approved"**, in the language they registered in, with **Submit your research**. |
| 2.5 | (Optional) tick several pending users → bulk **Approve**. | All approved, one email each. |

## Part 3 — Researcher: submit and track

| # | Do (JAC site) | Expect |
|---|---|---|
| 3.1 | Reload **Submit research**. | The full form now shows. |
| 3.2 | Submit with a missing title, a `.pdf` as the research file, and the pledge unticked. | Field errors under each field; nothing saved. |
| 3.3 | Submit properly: `.docx` research file, abstracts (Word or PDF), optional CV, pledge ticked. | Green box with a reference like **JAC-2026-0001**. |
| 3.4 | Researcher mailbox / journal mailbox. | Researcher: receipt with the reference. Journal: **"New research submitted: JAC-…"** with **Open the submission**. |
| 3.5 | **Track Research**. | The paper with **Status: Received**. |
| 3.6 | Sign out → **Researcher sign in** → **Forgot password?** → enter the email. | "If this email has an account…" message. Email with a reset link; the link opens the page in the language you asked from; set a new password → signed in on Track Research. |
| 3.7 | Try the same reset link again. | "This link is invalid or has expired." |

## Part 4 — Editor: screening and reviewers

| # | Do (Admin → JAC → **Submissions**) | Expect |
|---|---|---|
| 4.1 | Open the paper. | Status **Received**; files under the manuscript/attachments sections. |
| 4.2 | **Start initial check**. | Status **Initial check**; you become the handling editor; researcher emailed; Track page shows "Initial check". |
| 4.3 | **Send to reviewers** *before* uploading an anonymised copy. | Refused: upload the anonymised manuscript first. |
| 4.4 | **Edit** → upload a file in **Anonymised manuscript (for reviewers)** → save. | File saved. |
| 4.5 | **Send to reviewers** → pick Reviewer A and Reviewer B, due date → confirm. | Status **Under review**; table shows reviews **0 / 2**; each reviewer gets **"Review invitation: JAC-…"** (email + bell notification). |

## Part 5 — Reviewer

Sign in to the admin as Reviewer A.

| # | Do | Expect |
|---|---|---|
| 5.1 | Sidebar **JAC → My reviews**. | Only papers assigned to this reviewer: reference, title, round, due date. No researcher name anywhere. |
| 5.2 | **Open** → check the page. | Title, abstract, keywords, the **anonymised** manuscript only. |
| 5.3 | **Accept invitation**. | Status accepted; the report form unlocks. |
| 5.4 | Fill scores, **Recommendation: Accept as is**, comments to the author, confidential comments to the editor → **Submit review**. | Review completed and locked; editors alerted "A review of JAC-… is complete"; Submissions table shows **1 / 2**. |
| 5.5 | As Reviewer B, **Decline** a second test paper. | Editors alerted that the reviewer declined. |

### Tie-breaker (needs Reviewer C)

| # | Do | Expect |
|---|---|---|
| 5.6 | On a paper with A and B: A recommends **Accept as is**, B recommends **Reject**. | Reviewer C is invited automatically; editors alerted "The reviewers disagree… invited as third reviewer". |
| 5.7 | Remove the reviewer role from C first, then repeat 5.6 on another paper. | No one invited; editors asked to assign a third reviewer by hand. |

## Part 6 — Editor: decision, revisions, publication

| # | Do (Admin → Submissions → the paper) | Expect |
|---|---|---|
| 6.1 | **Record decision → Revisions requested**, with comments for the researcher. | Status **Revisions requested**; researcher emailed with the comments; Track page shows them under "Editors' comments". |
| 6.2 | Researcher emails the revised file; editor **Edit** → add the new version under the manuscript fields (and a new anonymised copy) → save. | Old versions kept. |
| 6.3 | **Start review of revised version**. | Round 2; the reviewers who completed round 1 are invited again; Track page shows "Review round 2". |
| 6.4 | Reviewers complete round 2 → **Record decision → Accepted**. | Status **Accepted**; reward amount defaults to 150 KWD; researcher emailed. |
| 6.5 | **Publish in an issue** → choose an issue. | Status **Published**; a **draft** article is created in that issue from the paper's details and latest manuscript; researcher emailed. |
| 6.6 | Admin → JAC → **Articles** → the new article → tick published. | The article appears on the issue page on the JAC site. |
| 6.7 | **Record reward payment** → amount and date. | Saved; the action disappears. |
| 6.8 | On another paper: **Withdraw** with a reason / **Record decision → Rejected**. | Closed; researcher emailed; no more action buttons. |

## Part 7 — Website settings smoke test

| # | Do (Admin → JAC) | Expect on the JAC site |
|---|---|---|
| 7.1 | **Homepage** → drag Editorial board to the top, hide Videos → Save. | Home page order changes; Videos section gone. |
| 7.2 | **Website settings → Header** → change the button text; add a search suggestion. | New button text; the word appears under the header search. |
| 7.3 | **Website settings → Footer** → add a link to a column. | Link shows in the footer. |
| 7.4 | **Website settings → Sidebars** → untick "For researchers links" for News item. | News pages lose that box. |
| 7.5 | **Website settings → Identity** → upload a logo and a favicon. | New logo in header, footer, printed pages and emails; new browser tab icon. |
| 7.6 | Sidebar **View website** (JAC group). | Opens the JAC site (Website address, or the configured JAC URL when empty). |
| 7.7 | On any JAC page press **Print** (or Ctrl+P) in Chrome/Edge. | Letterhead with logo on every page, footer with source link and contact details, "Page X of Y". |

## Reset between runs

Delete the test submissions and users in the admin (Submissions, Users), or use new emails each time.
