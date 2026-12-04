# Smart Job Recommendation System — Summary

## 1. Candidate Workflow

**Authentication**
- Candidate registers with phone number in format `+880 1XXXXXXXXX`
- Candidate logs in / logs out from the sidebar

**Profile**
- Candidate edits personal info: name, email, phone
- Sets job preference: category (dropdown from 33 configured categories)
- Adds education, online profiles (LinkedIn/GitHub/Portfolio), skills (chips, max 30), summary
- Adds work experience and projects as repeaters ("+ Add" buttons)
- Profile completeness shown as percentage (18 tracked fields)

**Job Browsing**
- Candidate views open jobs with filters: search, category, location (all 64 Bangladesh districts), job type (Full-time, Part-time, Contract, Internship, Remote)
- Each job card shows: company avatar, title, company, location, match score bar, fake risk score chip, apply button
- Pagination: 12 jobs per page

**Job Details**
- Candidate views full job description, salary (`TK X – TK Y`), required skills
- Sees match score and fake risk score
- Can apply or report the job

**Applications**
- Candidate views all applied jobs in a table with status
- Can delete an application

**Saved Jobs**
- Candidate can save/unsave jobs and view saved jobs grid

**Interviews**
- Candidate views interview invitations with company, status, scheduled date
- Can accept or reject each interview (notifies recruiter)

**Notifications**
- Candidate views all notifications and marks them as read

**CV Generation**
- Candidate chooses a template: Classic, Modern, or Europass
- CV shows: name, contact, summary, experience, projects, education, awards, skills, languages, certifications, links
- Can print or save as PDF

**Dashboard**
- Candidate sees stats: applications, upcoming interviews, saved jobs, profile views
- Sees recent applications table
- Sees up to 6 recommended jobs ranked by match score (fake/high-risk jobs excluded)
- Clicking a recommended job opens its details page

**Password Change**
- Candidate clicks name/email in sidebar → opens change password page
- Enters current password, new password, confirm password
- Password is updated with validation

**Sidebar Navigation**
- Dashboard, Jobs, Applications, Saved Jobs, Interviews, Profile, Change password, Log out
- Pending application and interview counts shown as badges
- Name/email box at bottom links to change password

**Theme**
- Crimson `#96171A` primary color
- All UI text in English (no Bangla/Banglish)
- Default avatar SVG fallback when no photo uploaded

---

## 2. Fake Job Detection

**Overview**
When a recruiter posts or updates a job, the system automatically calculates a fake risk score (0-100) using three layers: ML model, rule-based detector, and human candidate reports. Jobs are never blocked or hidden — the score is informational only.

**Recruiter Posts a Job**
1. Recruiter fills job form: title, location, type, salary, description, skills
2. Recruiter publishes the job
3. System calls the FastAPI detection service (port 8001) synchronously
4. Service returns: risk score, risk level (low/medium/high), reasons
5. Job is saved with risk score, risk level, risk reasons, model version, check time
6. Recruiter is notified of the safety check result
7. Job is immediately visible to candidates

**Candidate Sees Jobs**
- Job cards show `Fake risk score: X%` chip (low = green, medium = amber, high = crimson)
- Unscored jobs show "checking"
- Candidate can see every open job — high-risk jobs are not hidden

**Dashboard Recommendations**
- Up to 6 jobs recommended by match score
- Jobs with risk score >= 50 or marked suspicious are excluded from recommendations

**Reporting a Suspicious Job**
1. Candidate clicks "Report job" on a card or details page
2. Selects reason: asked_for_money, fake_company, wrong_info, or other + optional note
3. Report is saved as pending
4. When a job reaches 3 reports, the recruiter is notified automatically

**Detection Layers**
1. ML Model: trained on EMSCAD dataset (TF-IDF + handcrafted features), served via FastAPI `/predict`
2. Rule Layer: catches Bangladesh scams (registration fees, WhatsApp/Telegram-only, free email domains, unverified recruiters, earning claims)
3. Human Review: candidate reports feed back via `JobReport` → admin label export → ML retraining

**Database**
- `job_posts`: risk_score, risk_level, risk_reasons, review_status, model_version, checked_at
- `job_reports`: job, user, reason, note, status, reviewed_by

**Configuration**
- API URL and key for the FastAPI service
- Medium threshold (40) and high threshold (70) for risk levels
- Report threshold (3) for auto-escalation
