# Candidate Workflow — Complete Feature Guide

This document covers all candidate-side features of the Smart Job Recommendation System, including profile management, job browsing, applications, interviews, notifications, CV generation, and account settings.

---

## 1. Authentication

| Feature | Route | Description |
|---------|-------|-------------|
| Login | `GET /candidate/login` | Candidate login page |
| Register | `GET /candidate/register` | Candidate registration with phone validation (`+880 1XXXXXXXXX` format) |
| Logout | Sidebar → Log out | Logs out the candidate |

### Registration Fields
- Name, Email, Password, Phone (Bangladesh format: `+880 1XXXXXXXXX`)
- Preferred category (select from 33 configured job categories)
- Phone must be unique and follow the `+880` prefix pattern

---

## 2. Profile Management — `resources/views/candidate/profile/edit.blade.php`

### Profile Sections
1. **Personal Info** — Name, Email, Phone
2. **Job Preferences** — Preferred category (dropdown from `config/jobsphere.categories`)
3. **Education** — Degree, Institution, Major, Passing Year, Result (repeater with "+ Add education")
4. **Online Profiles** — LinkedIn, GitHub, Portfolio URLs
5. **Skills** — Chip-based input (max 30 skills)
6. **Summary / About you** — Text area (max 1000 characters)
7. **Work experience** — Repeater with company, title, start/end dates, description ("+ Add experience")
8. **Projects** — Repeater with title, link, description ("+ Add project")
9. **Save changes** — Primary submit button

### Profile Completeness
- Calculated as percentage based on filled fields
- Displayed as a progress bar at the top of the edit page
- 18 fields tracked: name, email, phone, category, degree, institution, major, grad_year, cgpa, summary, location, skills, languages, certifications, linkedin, github, portfolio

---

## 3. Job Browsing — `resources/views/candidate/jobs/index.blade.php`

### Filters
- **Search** — Title, company, or city
- **Category** — Dropdown from configured categories
- **Location** — All 64 Bangladesh districts (from `config/jobsphere.districts`)
- **Job Type** — Full-time, Part-time, Contract, Internship, Remote
- **Search** / **Reset** buttons

### Job Cards
Each card shows:
- Company avatar (initials-based, color-coded)
- Job title (clickable link to details page)
- Company name + Location
- Match score bar (0-100%)
- Risk score chip (fake job detection)
- Apply button (or "Applied" if already applied)
- Verified company badge (if recruiter is verified)

### Pagination
- 12 jobs per page
- Job count summary ("X jobs found")

---

## 4. Job Details — `resources/views/candidate/jobs/show.blade.php`

Each job page shows:
- Job title, company, location, type
- Salary displayed as `TK X – TK Y`
- Full job description
- Required skills (chips)
- Match score percentage
- Fake risk score chip
- "Apply now" button
- Verified company badge
- "Report job" button (opens report modal)

---

## 5. Applications — `resources/views/candidate/applications/index.blade.php`

- Table of all job applications
- Columns: Job, Company, Status, Applied date, Actions
- Empty state: "No applications yet. Browse jobs and apply."
- Delete application option

---

## 6. Saved Jobs — `resources/views/candidate/saved/index.blade.php`

- Grid of saved/bookmarked jobs
- Toggle save/unsave on job cards
- Empty state message

---

## 7. Interviews — `resources/views/candidate/interviews/index.blade.php`

- List of interview invitations
- Each interview shows: Job, Company, Status, Scheduled date
- **Accept / Reject** buttons per interview
- On accept/reject: notification sent to recruiter
- Status tracking: pending, accepted, rejected, cancelled, done

---

## 8. Notifications — `resources/views/candidate/notifications/index.blade.php`

- List of all notifications
- Mark as read functionality
- Notification types: job_safety_check, profile_view, job_reported, interview updates

---

## 9. CV Generation — `resources/views/candidate/profile/cv.blade.php`

### Templates
| Template | Description |
|----------|-------------|
| Classic | Two-column layout, suitable for any job |
| Modern | Banner + timeline design |
| Europass | Formal layout for international roles |

### CV Sections
- Header: Name, Contact info (phone, email, location, LinkedIn, GitHub, Portfolio)
- Summary / About me
- Experience (timeline)
- Projects (cards)
- Education
- Awards & Achievements
- Skills (chips)
- Languages
- Certifications
- Links

### Features
- Template picker (switch between Classic/Modern/Europass)
- Print / Save as PDF button
- Edit profile link
- Default avatar fallback if no photo uploaded
- Print-optimized CSS (hides header/picker on print)

---

## 10. Dashboard — `resources/views/candidate/dashboard.blade.php`

### Stats Cards
- Applications count
- Upcoming interviews count
- Saved jobs count
- Profile views count

### Applications Table
- Recent job applications with status

### Recommended Jobs
- Up to 6 jobs ranked by match score
- **Fake jobs excluded**: `risk_score >= 50` or `is_suspicious = true` filtered out
- Each card: title, company, location, match score bar, risk chip, apply button
- "View all jobs" link

---

## 11. Password Change — `resources/views/candidate/profile/password.blade.php`

- Route: `GET /candidate/password`, `PATCH /candidate/password`
- Accessible from sidebar → name/email box → "Change password"
- Fields: Current password, New password (min 8 chars), Confirm new password
- Validates current password is correct
- Validates new password is different from current
- Success message on change

---

## 12. Sidebar Navigation — `resources/views/partials/candidate-sidebar.blade.php`

| Nav Item | Route | Icon |
|----------|-------|------|
| Dashboard | `candidate.dashboard` | i-home |
| Jobs | `candidate.jobs` | i-brief |
| Applications | `candidate.applications` | i-users |
| Saved Jobs | `candidate.saved` | i-heart |
| Interviews | `candidate.interviews` | i-cal |
| Profile | `candidate.profile.edit` | i-user |
| Change password | `candidate.password` | i-lock |
| Log out | — | i-logout |

### Sidebar Bottom
- Logo: JobSphere
- Pending application count badge (on Applications nav)
- Pending interview count badge (on Interviews nav)
- Name + email box (clickable → Change password page)

---

## 13. Theme & Design

- **Primary color**: Crimson `#96171A` (--accent-deep)
- **Hardcoded CSS paths**: `/style/` instead of `asset()` (APP_URL compatibility)
- **Responsive**: Mobile-first with grid/timeline layouts
- **Print optimization**: CV templates print cleanly without header/picker
- **No Bangla/Banglish**: All UI text in English
- **Default avatar**: SVG fallback across all CV templates and profile pages

---

## 14. Routes Summary (Candidate)

| Method | URI | Name | Controller |
|--------|-----|------|------------|
| GET | `/candidate/dashboard` | `candidate.dashboard` | CandidateDashboardController |
| GET | `/candidate/jobs` | `candidate.jobs` | CandidateJobsController |
| GET | `/candidate/jobs/{job}` | `candidate.jobs.show` | CandidateJobsController |
| POST | `/candidate/jobs/{job}/apply` | `candidate.applications.store` | CandidateApplicationsController |
| POST | `/candidate/jobs/{job}/save` | `candidate.saved.toggle` | CandidateSavedJobsController |
| GET | `/candidate/saved` | `candidate.saved` | CandidateSavedJobsController |
| GET | `/candidate/applications` | `candidate.applications` | CandidateApplicationsController |
| DELETE | `/candidate/applications/{application}` | `candidate.applications.destroy` | CandidateApplicationsController |
| GET | `/candidate/interviews` | `candidate.interviews` | CandidateInterviewsController |
| POST | `/candidate/interviews/{interview}/accept` | `candidate.interviews.accept` | CandidateInterviewsController |
| POST | `/candidate/interviews/{interview}/reject` | `candidate.interviews.reject` | CandidateInterviewsController |
| POST | `/candidate/jobs/{job}/report` | `candidate.jobs.report` | CandidateJobsController |
| GET | `/candidate/notifications` | `candidate.notifications` | CandidateNotificationsController |
| PATCH | `/candidate/notifications/{notification}/read` | `candidate.notifications.read` | CandidateNotificationsController |
| GET | `/candidate/profile` | `candidate.profile.edit` | CandidateProfileController |
| PATCH | `/candidate/profile` | `candidate.profile.update` | CandidateProfileController |
| GET | `/candidate/profile/cv` | `candidate.profile.cv` | CandidateProfileController |
| GET | `/candidate/password` | `candidate.password` | CandidateProfileController |
| PATCH | `/candidate/password` | `candidate.password.update` | CandidateProfileController |
