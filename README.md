# MANUSIGHT: Centralized Manuscript Management System with Reviewer Recommendation and Random Forest Regression-Based Timeline Estimation

A journal editorial management platform built on **Laravel 11**, using **Tailwind CSS** and **Alpine.js** for the front end. MANUSIGHT digitizes the full academic publishing lifecycle — from manuscript submission and peer review to copyediting, typesetting, production, and final publication — for authors, reviewers, editors, Editors-in-Chief, Technical Working Group (TWG) members, and Publication Directors.

---

## 📑 Table of Contents:
- [📋 Project Overview](#-project-overview)
- [🎓 Course Information](#-course-information)
- [✨ Project Features](#-project-features)
- [⚡ Quick Start](#-quick-start)
- [🔐 Roles & Demo Accounts](#-roles--demo-accounts)
- [📂 Database Architecture](#-database-architecture)
- [🛣️ Route & Access Structure](#️-route--access-structure)
- [🏗️ Code Organization](#️-code-organization)
- [🚧 Status & Remaining Work](#-status--remaining-work)

---

## 📋 Project Overview

**MANUSIGHT** addresses the coordination problems of fragmented, manual editorial workflows — scattered files, unclear reviewer assignments, missed deadlines, and inconsistent communication — by consolidating manuscript submission, peer review, revision tracking, copyediting, production, and publication into a single centralized platform.

On top of the core workflow, MANUSIGHT adds two intelligence-driven modules:
- A **Reviewer Recommendation** module that matches manuscripts to suitable reviewers by subject area/keyword expertise, current workload, and availability.
- A **Random Forest Regression-based Timeline Estimation** module that forecasts how long each editorial stage will take, based on manuscript metadata, reviewer factors, and historical workflow data.

Real-time notifications and deadline reminders keep authors, reviewers, and editors in sync throughout the process.

## 🤖 Machine Learning Implementation

MANUSIGHT includes a separate machine learning component for publishing timeline estimation.

The Random Forest Regression implementation is maintained in a dedicated repository:

**[Random Forest Publishing Timeline Estimation](https://github.com/mariel-ogabar/random-forest-publishing-timeline-estimation)**

The machine learning component is developed separately from the Laravel web application. Refer to the linked repository for the model implementation, training workflow, evaluation details, and API documentation.

The Laravel application and machine learning component are maintained in separate repositories as parts of the MANUSIGHT project.

---

## 🎓 Course Information

- **Institution**: Polytechnic University of the Philippines (PUP), College of Computer and Information Sciences
- **Program**: BS Information Technology
- **Project Type**: Capstone Project
- **Project Title**: MANUSIGHT — Centralized Manuscript Management System with Reviewer Recommendation and Random Forest Regression-Based Timeline Estimation
- **Group**: Group 5

### Team

| Name | Role |
|---|---|
| Mariel L. Ogabar | Project Manager / ML Lead |
| Princess Hanna C. Jurada | Backend Lead |
| Marylyn T. Japitan | Documentation Lead |
| Mikylla P. Remigio | Frontend Lead |

*Roles reflect primary ownership — all members collaborate across areas as needed.*

---

## ✨ Project Features

### 1. Centralized Manuscript Dashboard
Covers the full manuscript lifecycle in one platform — submission, initial screening, peer review, revision, copyediting, typesetting, production, and final publication — with role-specific dashboards for each user type.

### 2. Role-Based Access Control (RBAC)
Built on **Spatie Laravel-Permission**, with seven distinct roles: `publication_director`, `eic` (Editor-in-Chief), `author`, `reviewer`, `editor`, `twg_coordinator`, and `twg_member`. Each role has its own route group, dashboard, and permitted actions.

### 3. Multi-Stage Editorial Workflow
Manuscripts move through tracked stages and sub-stages — initial assessment, peer review (with multiple rounds), editorial decision, copyediting, typesetting, final proofing, and production — each with its own substage tracking fields.

### 4. Reviewer Recommendation *(in progress)*
Matches manuscripts to reviewers using subject area/keyword overlap (`ReviewerExpertise`), current workload, and availability (`ReviewerProfile`). Scoring logic and the recommendation UI are still being built.

### 5. Random Forest Regression Timeline Estimation

A machine learning component developed using Random Forest Regression to estimate the processing duration of publishing workflow stages.

The model implementation and its supporting training and evaluation details are maintained in the [Random Forest Publishing Timeline Estimation repository](https://github.com/mariel-ogabar/random-forest-publishing-timeline-estimation). Refer to that repository for the current implementation status and measured results.

### 6. Notifications & Deadline Reminders
Automated in-app notifications (`ManuscriptNotification`, `JournalStaffNotification`) keep authors, reviewers, and editors updated on status changes, assignments, and pending actions.

### 7. Manuscript Annotation & Revision Tracking
Reviewers and editors can annotate manuscripts directly, with annotations tied to specific manuscript files and linked into the revision history.

### 8. Publication Issue Management
TWG and Publication Director roles can assemble publication issues, attach/detach manuscripts, send issues to layout, and publish finalized issues — including DOI and page metadata handling.

---

## ⚡ Quick Start

### I. System Requirements
- **PHP:** 8.2 or higher
- **Composer:** Latest version
- **Node.js & NPM:** for frontend asset compilation
- **Local Server:** Laragon (recommended) or XAMPP
- **Database:** MySQL / MariaDB (SQLite also supported for local dev)

### II. Installation Steps

**1. Obtain the source code**
```bash
git clone <this-repository-url>
cd manusight2
```

**2. Install dependencies**
```bash
# PHP dependencies
composer install

# Frontend dependencies
npm install
npm run build
```

**3. Configure environment variables**
```bash
cp .env.example .env
php artisan key:generate
```

**4. Database setup**

Using Laragon/XAMPP, create a database (e.g. `manusight_db`), then update `.env`:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=manusight_db
DB_USERNAME=root
DB_PASSWORD=
```

**5. Run migrations and seeders**
```bash
php artisan migrate --seed
```
This creates roles/permissions, subject areas, demo journals, an admin account, and demo users/workflow data.

**6. Serve the application**
```bash
php artisan serve
```

---

## 🔐 Roles & Demo Accounts

MANUSIGHT uses **Spatie Laravel-Permission** for RBAC, seeded via `RoleSeeder`. Available roles:

| Role | Responsibilities |
|---|---|
| `publication_director` | Manages journals, staff invitations, subject areas, and publication issues |
| `eic` | Editor-in-Chief — initial manuscript assessment, editor assignment, final decisions, journal staff |
| `author` | Submits manuscripts, tracks status, uploads revisions, responds to editorial actions |
| `reviewer` | Reviews assigned manuscripts, submits recommendations, uploads review attachments |
| `editor` | Assigns reviewers, sets deadlines, records recommendations, manages review rounds |
| `twg_coordinator` / `twg_member` | Manages copyediting/typesetting/production workflow and publication issue layout |

Demo accounts are created by `AdminUserSeeder` and `DemoUsersSeeder` — check those seeder files for current credentials after running `migrate --seed`.

---

## 📂 Database Architecture

### 👤 Identity & Security
- **`users`** — core account data
- **`roles` / `permissions` / `model_has_roles`** — Spatie RBAC tables
- **`author_profiles`**, **`reviewer_profiles`**, **`reviewer_expertises`** — role-specific profile data

### 📦 Editorial Workflow
- **`journals`** — journal definitions, staffed by EIC/TWG coordinators
- **`manuscripts`** — master record: stage, production/copyediting/typesetting/final-proof substages, assigned editor/copyeditor/typesetter, current review round
- **`manuscript_reviewer`** — pivot tracking reviewer status, review type, invitation/response/due dates per round
- **`reviews`** / **`review_attachments`** — reviewer submissions and supporting files
- **`manuscript_files`** — versioned manuscript file uploads, including PDF preview paths
- **`manuscript_annotations`** — in-document comments tied to specific files and regions
- **`editorial_feedbacks`** — stage-specific editorial feedback, with optional annotation/PDF preview support
- **`subject_areas`** / **`journal_subject_area`** / **`reviewer_subject_area`** — subject-area taxonomy linking journals, manuscripts, and reviewer expertise
- **`publication_issues`** / **`manuscript_issues`** — publication issue assembly and manuscript-to-issue linkage
- **`journal_staff`** — journal-level staff assignments

---

## 🛣️ Route & Access Structure

Routes are grouped by role under `auth`/`verified` middleware, each with a `role:<name>` guard and named prefix:

| Prefix | Role Guard | Key Actions |
|---|---|---|
| `/author` | `author` | View journals, manuscript workflow, submit agreements/reviews, upload revisions |
| `/publication-director` | `publication_director` | Manage journals, staff, subject areas, publication issues |
| `/eic` | `eic` | Dashboard, journal/staff management, manuscript assessment, editor assignment, final decisions |
| `/reviewer` | `reviewer` | Dashboard, manuscript review, responses, review attachments |
| `/editor` | `editor` | Assign/cancel reviewers, set deadlines, evaluations, recommendations, review rounds |
| `/twg` | `twg_coordinator\|twg_member` | Copyediting/typesetting/production workflow, task queue, issue layout |

---

## 🏗️ Code Organization

```
manusight2/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                        # Journal & staff invitation management
│   │   │   ├── Author/                       # Author workflow & manuscript submission
│   │   │   ├── Editor/                       # Reviewer assignment, evaluation, recommendations
│   │   │   ├── Eic/                          # Editor-in-Chief journal management
│   │   │   ├── PublicationDirector/          # Publication issues, subject areas
│   │   │   ├── Twg/                          # Copyediting/typesetting/production workflow
│   │   │   ├── NotificationController.php
│   │   │   ├── ReviewerController.php        # Reviewer dashboard, review submission
│   │   │   └── ManuscriptAnnotationController.php
│   │   └── Middleware/
│   ├── Models/                               # Eloquent entities
│   │   ├── Manuscript.php                    # Core record — stage, substages, assignments
│   │   ├── Review.php / ReviewAttachment.php
│   │   ├── ReviewerProfile.php / ReviewerExpertise.php
│   │   ├── Journal.php / JournalStaff.php
│   │   ├── SubjectArea.php
│   │   ├── PublicationIssue.php / ManuscriptIssue.php
│   │   ├── ManuscriptAnnotation.php / ManuscriptFile.php
│   │   └── EditorialFeedback.php
│   └── Notifications/
│       ├── ManuscriptNotification.php
│       └── JournalStaffNotification.php
├── database/
│   ├── migrations/                           # 60+ migrations tracking schema evolution
│   └── seeders/
│       ├── RoleSeeder.php                    # 7 editorial roles
│       ├── SubjectAreaSeeder.php
│       ├── DemoJournalSeeder.php / DemoUsersSeeder.php
│       ├── AdminUserSeeder.php
│       └── WorkflowDemoSeeder.php            # Sample manuscripts across workflow stages
├── resources/
│   ├── css/ js/                              # Tailwind + Alpine.js
│   └── views/                                # Blade views, organized per role
├── routes/
│   └── web.php                               # Role-gated route groups
├── composer.json / package.json
└── vite.config.js
```

---

### Timeline monitoring and alerts (Phases 3-4)

`php artisan timeline:monitor` (hourly) caches every stage's status and runs the alert engine. Alerts never change a date.

- **Who is told:** `RecipientResolver` maps each alert type to author / reviewer / editor / EIC / TWG coordinator / publication director from existing relations.
- **Escalation:** overdue stages (and silent reviewers) climb the ladder in `config/timeline.php` (`TIMELINE_ESCALATION_DAYS`, default `0,1,3,5`). Each rung notifies once; same-day re-runs are silent.
- **Channels:** INFO alerts are in-app only; WARNING and above also send mail.
- **Lifecycle:** each recipient has their own unread / read / acknowledged / resolved state (`POST /alerts/{id}/read|acknowledge|resolve`). Resolve returns 422 while the condition still exists; the monitor auto-resolves cleared alerts.
- **Retired:** `manuscripts:check-deadlines` is no longer scheduled (it re-notified authors daily). The monitor sends one revision reminder per level.

**First deploy / rollout**

1. Set `TIMELINE_NOTIFY=false`, run `php artisan timeline:backfill`, then `php artisan timeline:adopt-backlog` (records current conditions as alerts without notifying anyone).
2. Set `TIMELINE_NOTIFY=true`. `TIMELINE_MAX_NOTIFICATIONS_PER_RUN` (default 50) caps one run; anything held back goes out on later runs.

**Server requirements** (not in `deploy/`; verify on the host): a cron entry `* * * * * php /path/to/artisan schedule:run` for the hourly monitor, and mail configured (`MAIL_MAILER`). Alert notifications are sent inline, so a queue worker is not required for them.

Demo data: `php artisan db:seed --class=TimelineMonitoringDemoSeeder` (one manuscript per scenario, no emails sent).

---

## 🚧 Status & Remaining Work

The MANUSIGHT project includes the core editorial workflow, notification infrastructure, and a separately maintained machine learning component.

The following components have different implementation statuses:

- **Core Editorial Workflow:** Covers manuscript submission, initial assessment, peer review, revision, copyediting, typesetting, production, and publication.
- **Reviewer Recommendation:** Data models for reviewer profiles and expertise are implemented. Matching/scoring logic and the recommendation interface remain in development.
- **Random Forest Timeline Estimation:** The machine learning implementation is maintained in a [separate repository](https://github.com/mariel-ogabar/random-forest-publishing-timeline-estimation). Refer to that repository for the implemented model, training and evaluation details, and current development status.
- **System Integration:** Further integration, testing, and deployment work may continue as the project develops.
