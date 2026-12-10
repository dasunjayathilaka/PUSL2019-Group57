# Database Design – AI Projects & Services Freelancing Platform

Supporting material for Report Sections 1–3. Database: `ai_freelance_platform` (MySQL 8 / MariaDB 10.4+).

## 1. Assumptions

1. Every person who logs in has exactly one row in `users`. `users` is specialised into **Freelancer**, **Client** and **Staff**: the specialisation is disjoint (one role per account) and total (no account without a sub-type). Staff covers administrative staff and managers.
2. A client can be an individual or an organisation. Both are stored in `clients` and told apart by `client_type`.
3. Freelancers can have many skills and offer many services, and each service can have its own price (M:N with attributes).
4. A project belongs to one client and one main AI category. It may need many skills and has one or more requirements.
5. A project requirement has no meaning without its project, so it is a **weak entity** (key = project_id + requirement_no).
6. A freelancer may submit **only one proposal per project**.
7. **One freelancer is selected per project** (one assignment per project). The assignment is created from the accepted proposal, and its agreed amount is the bid amount.
8. A client may pay an assignment in several instalments, but the total may never exceed the agreed amount.
9. The platform takes a tiered commission from every payment: 10 % up to $1,000, 8 % up to $5,000 and 5 % above $5,000. The freelancer receives the rest.
10. Reviews are allowed only after an assignment is completed: one review from the client and one from the freelancer.
11. Any participant can raise a dispute about a project. While a dispute is open, an in-progress project is marked *disputed*. Disputes are handled by staff.
12. All amounts are stored in USD. For hourly projects the budget is the estimated total cost.
13. Derived values (ratings, amount paid, payment status and earnings) are stored to make reporting fast, and triggers keep them correct.

## 2. EER diagram (Mermaid – renders on GitHub)

```mermaid
erDiagram
    USERS ||--o| FREELANCERS : "is a"
    USERS ||--o| CLIENTS : "is a"
    USERS ||--o| STAFF : "is a"
    AI_CATEGORIES ||--o{ AI_SKILLS : groups
    AI_CATEGORIES ||--o{ AI_SERVICES : groups
    AI_CATEGORIES ||--o{ PROJECTS : classifies
    FREELANCERS ||--o{ FREELANCER_SKILLS : has
    AI_SKILLS ||--o{ FREELANCER_SKILLS : "held by"
    FREELANCERS ||--o{ FREELANCER_SERVICES : offers
    AI_SERVICES ||--o{ FREELANCER_SERVICES : "offered by"
    CLIENTS ||--o{ PROJECTS : posts
    PROJECTS ||--|{ PROJECT_REQUIREMENTS : "has (weak)"
    PROJECTS ||--o{ PROJECT_SKILLS : requires
    AI_SKILLS ||--o{ PROJECT_SKILLS : "required by"
    PROJECTS ||--o{ PROPOSALS : receives
    FREELANCERS ||--o{ PROPOSALS : submits
    PROPOSALS ||--o| ASSIGNMENTS : "accepted as"
    PROJECTS ||--o| ASSIGNMENTS : "assigned via"
    FREELANCERS ||--o{ ASSIGNMENTS : works
    ASSIGNMENTS ||--o{ PAYMENTS : "paid by"
    ASSIGNMENTS ||--o{ REVIEWS : "reviewed in"
    USERS ||--o{ REVIEWS : writes
    PROJECTS ||--o{ DISPUTES : "subject of"
    USERS ||--o{ DISPUTES : raises
    STAFF ||--o{ DISPUTES : handles
    PROJECTS ||--o{ PROJECT_STATUS_HISTORY : tracks
```

Participation:
- Every project must have a client (total participation). A client does not need to have a project (partial).
- Every proposal must belong to one project and one freelancer (total).
- Every assignment must have exactly one project, one proposal and one freelancer (total). A project may have no assignment yet (partial).
- Every payment and every review must belong to an assignment (total).
- Every requirement must belong to a project (total, identifying).

## 3. Relational mapping (ER → tables)

| Step | Rule applied | Result |
|---|---|---|
| 1 | Regular strong entities become tables | `users`, `ai_categories`, `ai_skills`, `ai_services`, `projects`, `proposals`, `assignments`, `payments`, `reviews`, `disputes` |
| 2 | Weak entity: table with owner PK + partial key | `project_requirements (project_id FK, requirement_no)` with PK (project_id, requirement_no) |
| 3 | Specialisation (option 8A: one table per sub-class sharing the super-class PK) | `freelancers.freelancer_id`, `clients.client_id` and `staff.staff_id` are each PK and also FK → `users.user_id` |
| 4 | 1:N relationships: FK on the N side | `ai_skills.category_id`, `ai_services.category_id`, `projects.client_id`, `projects.category_id`, `proposals.project_id`, `proposals.freelancer_id`, `payments.assignment_id`, `disputes.project_id / raised_by / handled_by`, `project_status_history.project_id` |
| 5 | 1:1 relationships: FK + UNIQUE | `assignments.project_id` UNIQUE, `assignments.proposal_id` UNIQUE |
| 6 | M:N relationships: junction table with composite PK and relationship attributes | `freelancer_skills (proficiency_level, years_experience)`, `freelancer_services (service_rate, delivery_days)`, `project_skills (min_proficiency)` |
| 7 | Multivalued attribute (project requirements) | Covered by the weak-entity table in step 2 |
| 8 | Recursive-style user relationship in reviews | `reviews.reviewer_id` and `reviews.reviewee_id`, both FK → `users` |

Relational schema (PK **bold**, FK *italic*):

- users(**user_id**, email, password_hash, role, account_status, created_at, last_login)
- staff(***staff_id***, full_name, job_title, department, phone, hired_date)
- freelancers(***freelancer_id***, full_name, phone, country, city, headline, bio, hourly_rate, experience_years, availability, avg_rating, total_earnings)
- clients(***client_id***, client_type, display_name, contact_person, phone, country, city, industry, website, avg_rating)
- ai_categories(**category_id**, category_name, description, is_active)
- ai_skills(**skill_id**, *category_id*, skill_name, description)
- freelancer_skills(***freelancer_id***, ***skill_id***, proficiency_level, years_experience)
- ai_services(**service_id**, *category_id*, service_name, description, base_price)
- freelancer_services(***freelancer_id***, ***service_id***, service_rate, delivery_days, notes)
- projects(**project_id**, *client_id*, *category_id*, title, description, budget_type, budget_min, budget_max, deadline, status, posted_at)
- project_requirements(***project_id***, **requirement_no**, requirement_text, priority)
- project_skills(***project_id***, ***skill_id***, min_proficiency)
- proposals(**proposal_id**, *project_id*, *freelancer_id*, cover_letter, bid_amount, estimated_days, status, submitted_at)
- assignments(**assignment_id**, *project_id*, *freelancer_id*, *proposal_id*, agreed_amount, start_date, due_date, completed_date, progress_percent, status, amount_paid, payment_status)
- payments(**payment_id**, *assignment_id*, amount, platform_fee, freelancer_amount, payment_method, transaction_ref, payment_status, paid_at, note)
- reviews(**review_id**, *assignment_id*, *reviewer_id*, *reviewee_id*, reviewer_role, rating, comment, created_at)
- disputes(**dispute_id**, *project_id*, *raised_by*, *handled_by*, subject, description, status, resolution, created_at, resolved_at)
- project_status_history(**history_id**, *project_id*, old_status, new_status, changed_at, note)

## 4. Normalisation to 3NF

**Starting point (UNF).** A single "freelance job" record holds: client details, project details, a repeating group of required skills, a repeating group of requirements, a repeating group of proposals (each with freelancer details and freelancer skills), the selected freelancer, a repeating group of payments and a repeating group of reviews.

**1NF – remove repeating groups and make values atomic.**
- Required skills move to `project_skills (project_id, skill_id, ...)`.
- Requirements move to `project_requirements (project_id, requirement_no, ...)`.
- Proposals move to `proposals (proposal_id, project_id, freelancer_id, ...)`.
- Payments move to `payments` and reviews move to `reviews`.
- Freelancer skills move to `freelancer_skills (freelancer_id, skill_id, ...)`.
- Every column now holds one atomic value. For example, a skill list is no longer stored as comma-separated text.

**2NF – remove partial dependencies (attributes that depend on only part of a composite key).**
- In `freelancer_skills (freelancer_id, skill_id, proficiency_level, skill_name, category_name)`, `skill_name` and `category_name` depend only on `skill_id`. They move to `ai_skills`.
- In `project_skills (project_id, skill_id, ...)`, project title and budget depend only on `project_id` and stay in `projects`.
- In `freelancer_services (freelancer_id, service_id, service_rate, service_name, base_price)`, `service_name` and `base_price` depend only on `service_id`. They move to `ai_services`.

**3NF – remove transitive dependencies (non-key attribute depends on another non-key attribute).**
- In `projects (project_id, client_id, client_name, client_country, ...)`: project_id → client_id → client_name. Client data moves to `clients`.
- In `ai_skills (skill_id, category_id, category_name)`: category_name depends on category_id. It moves to `ai_categories`.
- In `proposals (proposal_id, freelancer_id, freelancer_name, hourly_rate, ...)`: freelancer data moves to `freelancers`.
- In `payments (payment_id, assignment_id, project_id, client_id, ...)`: project and client can be reached through the assignment, so they are not repeated.
- Login data (email, password, role) is common to all user types. It moves to the `users` super-class.

**Controlled denormalisation.** Five columns are stored even though they could be calculated: `freelancers.avg_rating`, `clients.avg_rating`, `freelancers.total_earnings`, `assignments.amount_paid` and `assignments.payment_status`. This avoids running aggregate queries on every dashboard load. They are never updated by the application, only by triggers (section 5), so they cannot become inconsistent.

## 5. Integrity objects

| Type | Name | Purpose |
|---|---|---|
| Trigger | `trg_assignments_after_insert` | Selecting a freelancer sets the project to *in_progress*, accepts the chosen proposal and rejects the other open proposals |
| Trigger | `trg_payments_before_insert` | Blocks overpayment and payments on cancelled work; calculates `platform_fee` and `freelancer_amount` with `fn_platform_fee()` |
| Trigger | `trg_payments_after_insert` / `_after_update` | Updates `amount_paid` and freelancer earnings; reverses them on refund or failure |
| Trigger | `trg_assignments_before_update` | Derives `payment_status`; sets 100 % progress and the completion date |
| Trigger | `trg_assignments_after_update` | Completing or cancelling an assignment completes or cancels the project |
| Trigger | `trg_proposals_before_insert` | Accepts proposals only on open projects and only from active freelancers |
| Trigger | `trg_assignments_before_insert` | Checks that the proposal matches the project and freelancer, and that the project is open |
| Trigger | `trg_reviews_before_insert` / `_after_insert` | Reviews only for completed work and only by its participants; recalculates ratings |
| Trigger | `trg_projects_after_insert` / `_after_update` | Writes every status change to `project_status_history` (project tracking) |
| Trigger | `trg_disputes_*` | An open dispute freezes the project; closing the last one restores it; sets `resolved_at` |
| UDF | `fn_platform_fee(amount)` | Tiered commission |
| UDF | `fn_user_rating(user_id)` | Average rating received |
| UDF | `fn_outstanding_amount(assignment_id)` | Balance still owed |
| UDF | `fn_skill_match_percent(freelancer_id, project_id)` | % of the required skills met at the minimum level |
| UDF | `fn_client_total_spent(client_id)` | Lifetime client spend |
| View | `vw_freelancer_project_summary` | Proposals, assignments, contract value and earnings per freelancer |
| View | `vw_client_project_summary` | Projects by status and total spend per client |
| View | `vw_project_payment_summary` | Agreed, paid, outstanding and fees per project |
| View | `vw_ai_service_report` | Service supply and pricing by category |
| View | `vw_open_projects` | Job board with required skills and bid counts |
| View | `vw_monthly_revenue` | Gross volume, platform revenue and payouts by month |
| Procedure | `sp_register_project` | Creates a project with its skills and requirements in one transaction |
| Procedure | `sp_accept_proposal` | Client hires a freelancer (fires the assignment triggers) |
| Procedure | `sp_record_payment` | Records a payment and returns the new balance |
| Procedure | `sp_complete_assignment` | Approves the work |
| Procedure | `sp_find_freelancers_by_skills` | Ranks freelancers for a project by skill match, then rating |
| Procedure | `sp_freelancer_report` | Per-project earnings and rating report for a freelancer |
| Procedure | `sp_revenue_report` | Revenue by month and AI category for a date range |

Indexes: `idx_projects_status`, `idx_projects_category`, `idx_proposals_status` and `idx_payments_paid_at` support the most common filters and reports. In addition, every PK, FK and UNIQUE constraint is indexed automatically by InnoDB.

Security (ALO 2): all application queries use prepared statements, so SQL injection is blocked. Passwords are stored as bcrypt hashes. Output is HTML-escaped to prevent XSS. Every form carries a CSRF token. Each page checks the user's role on the server. Part 7 of `ai_freelance_platform.sql` creates least-privilege database accounts, and `CHECK`, `UNIQUE` and `FOREIGN KEY` constraints plus triggers protect integrity even if the web layer is bypassed.

## 6. Data dictionary

### ai_categories

| Field | Type | Constraints | Description |
|---|---|---|---|
| category_id | smallint(5) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique category number |
| category_name | varchar(60) | UNIQUE, NOT NULL | AI area, e.g. Computer Vision |
| description | varchar(255) | NULL | Short description |
| is_active | tinyint(1) | NOT NULL, DEFAULT 1 | Hidden categories are not offered in forms |

### ai_services

| Field | Type | Constraints | Description |
|---|---|---|---|
| service_id | smallint(5) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique service number |
| category_id | smallint(5) unsigned | FK→ai_categories.category_id, NOT NULL | AI area of the service |
| service_name | varchar(100) | UNIQUE, NOT NULL | Service package name |
| description | varchar(255) | NULL | What the service includes |
| base_price | decimal(10,2) | NOT NULL | Suggested starting price |

Table constraints: `chk_service_price`: `base_price` > 0

### ai_skills

| Field | Type | Constraints | Description |
|---|---|---|---|
| skill_id | smallint(5) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique skill number |
| category_id | smallint(5) unsigned | FK→ai_categories.category_id, NOT NULL | AI area the skill belongs to |
| skill_name | varchar(80) | UNIQUE, NOT NULL | Skill name, e.g. PyTorch |
| description | varchar(255) | NULL | Short description |

### assignments

| Field | Type | Constraints | Description |
|---|---|---|---|
| assignment_id | int(10) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique assignment number |
| project_id | int(10) unsigned | FK→projects.project_id, UNIQUE, NOT NULL | Project being delivered |
| freelancer_id | int(10) unsigned | FK→freelancers.freelancer_id, NOT NULL | Selected freelancer |
| proposal_id | int(10) unsigned | FK→proposals.proposal_id, UNIQUE, NOT NULL | Accepted proposal |
| agreed_amount | decimal(10,2) | NOT NULL | Contract value |
| start_date | date | NOT NULL | Work start date |
| due_date | date | NOT NULL | Agreed due date |
| completed_date | date | NULL | Date work was approved |
| progress_percent | tinyint(3) unsigned | NOT NULL, DEFAULT 0 | Progress reported by freelancer |
| status | enum('active','submitted','completed','cancelled') | NOT NULL, DEFAULT active | Delivery status |
| amount_paid | decimal(10,2) | NOT NULL, DEFAULT 0.00 | Total completed payments (trigger maintained) |
| payment_status | enum('unpaid','partial','paid') | NOT NULL, DEFAULT unpaid | unpaid / partial / paid (trigger maintained) |

Table constraints: `chk_asg_amount`: `agreed_amount` > 0; `chk_asg_dates`: `due_date` >= `start_date`; `chk_asg_progress`: `progress_percent` between 0 and 100; `chk_asg_paid`: `amount_paid` >= 0 and `amount_paid` <= `agreed_amount`

### clients

| Field | Type | Constraints | Description |
|---|---|---|---|
| client_id | int(10) unsigned | PK, FK→users.user_id, NOT NULL | Client (same as users.user_id) |
| client_type | enum('individual','organization') | NOT NULL | Individual person or organisation |
| display_name | varchar(120) | NOT NULL | Person or organisation name |
| contact_person | varchar(100) | NULL | Contact person for organisations |
| phone | varchar(20) | NULL | Contact number |
| country | varchar(60) | NOT NULL | Country |
| city | varchar(60) | NULL | City |
| industry | varchar(80) | NULL | Business sector |
| website | varchar(150) | NULL | Organisation website |
| avg_rating | decimal(3,2) | NOT NULL, DEFAULT 0.00 | Average rating from freelancers (trigger maintained) |

Table constraints: `chk_cl_rating`: `avg_rating` between 0 and 5

### disputes

| Field | Type | Constraints | Description |
|---|---|---|---|
| dispute_id | int(10) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique dispute number |
| project_id | int(10) unsigned | FK→projects.project_id, NOT NULL | Project concerned |
| raised_by | int(10) unsigned | FK→users.user_id, NOT NULL | User who complained |
| handled_by | int(10) unsigned | FK→staff.staff_id, NULL | Staff member handling it |
| subject | varchar(150) | NOT NULL | Short title |
| description | text | NOT NULL | Details of the complaint |
| status | enum('open','investigating','resolved','rejected') | NOT NULL, DEFAULT open | Handling status |
| resolution | varchar(500) | NULL | Decision recorded by staff |
| created_at | datetime | NOT NULL, DEFAULT current_timestamp() | Date/time raised |
| resolved_at | datetime | NULL | Date/time closed (trigger set) |

### freelancers

| Field | Type | Constraints | Description |
|---|---|---|---|
| freelancer_id | int(10) unsigned | PK, FK→users.user_id, NOT NULL | Freelancer (same as users.user_id) |
| full_name | varchar(100) | NOT NULL | Freelancer name |
| phone | varchar(20) | NULL | Contact number |
| country | varchar(60) | NOT NULL | Country of residence |
| city | varchar(60) | NULL | City |
| headline | varchar(150) | NOT NULL | One-line professional title |
| bio | text | NULL | Profile description |
| hourly_rate | decimal(10,2) | NOT NULL | Standard hourly rate (USD) |
| experience_years | tinyint(3) unsigned | NOT NULL, DEFAULT 0 | Years of AI experience |
| availability | enum('available','busy','unavailable') | NOT NULL, DEFAULT available | Current availability for new work |
| avg_rating | decimal(3,2) | NOT NULL, DEFAULT 0.00 | Average rating from clients (trigger maintained) |
| total_earnings | decimal(12,2) | NOT NULL, DEFAULT 0.00 | Net earnings after platform fees (trigger maintained) |

Table constraints: `chk_fl_rate`: `hourly_rate` > 0; `chk_fl_exp`: `experience_years` <= 60; `chk_fl_rating`: `avg_rating` between 0 and 5

### freelancer_services

| Field | Type | Constraints | Description |
|---|---|---|---|
| freelancer_id | int(10) unsigned | PK, FK→freelancers.freelancer_id, NOT NULL | Freelancer offering the service |
| service_id | smallint(5) unsigned | PK, FK→ai_services.service_id, NOT NULL | Service offered |
| service_rate | decimal(10,2) | NOT NULL | Freelancer's own price |
| delivery_days | smallint(5) unsigned | NOT NULL | Typical delivery time |
| notes | varchar(255) | NULL | Extra details |

Table constraints: `chk_fsv_rate`: `service_rate` > 0; `chk_fsv_days`: `delivery_days` between 1 and 365

### freelancer_skills

| Field | Type | Constraints | Description |
|---|---|---|---|
| freelancer_id | int(10) unsigned | PK, FK→freelancers.freelancer_id, NOT NULL | Freelancer who has the skill |
| skill_id | smallint(5) unsigned | PK, FK→ai_skills.skill_id, NOT NULL | Skill held |
| proficiency_level | enum('beginner','intermediate','advanced','expert') | NOT NULL | Self-assessed level (ordered enum) |
| years_experience | tinyint(3) unsigned | NOT NULL, DEFAULT 0 | Years using this skill |

Table constraints: `chk_fs_years`: `years_experience` <= 60

### payments

| Field | Type | Constraints | Description |
|---|---|---|---|
| payment_id | int(10) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique payment number |
| assignment_id | int(10) unsigned | FK→assignments.assignment_id, NOT NULL | Assignment being paid |
| amount | decimal(10,2) | NOT NULL | Amount paid by client |
| platform_fee | decimal(10,2) | NOT NULL, DEFAULT 0.00 | Commission from fn_platform_fee() (trigger set) |
| freelancer_amount | decimal(10,2) | NOT NULL, DEFAULT 0.00 | Amount after fee (trigger set) |
| payment_method | enum('card','bank_transfer','paypal','wallet') | NOT NULL | How the client paid |
| transaction_ref | varchar(40) | UNIQUE, NOT NULL | Unique gateway / bank reference |
| payment_status | enum('pending','completed','failed','refunded') | NOT NULL, DEFAULT completed | Payment state |
| paid_at | datetime | NOT NULL, DEFAULT current_timestamp() | Date/time of payment |
| note | varchar(255) | NULL | Milestone or comment |

Table constraints: `chk_pay_amount`: `amount` > 0; `chk_pay_fee`: `platform_fee` >= 0 and `platform_fee` <= `amount`

### projects

| Field | Type | Constraints | Description |
|---|---|---|---|
| project_id | int(10) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique project number |
| client_id | int(10) unsigned | FK→clients.client_id, NOT NULL | Client who posted the project |
| category_id | smallint(5) unsigned | FK→ai_categories.category_id, NOT NULL | Main AI area |
| title | varchar(150) | NOT NULL | Project title |
| description | text | NOT NULL | Full project brief |
| budget_type | enum('fixed','hourly') | NOT NULL, DEFAULT fixed | Fixed price or hourly (estimated total) |
| budget_min | decimal(10,2) | NOT NULL | Lowest budget |
| budget_max | decimal(10,2) | NOT NULL | Highest budget |
| deadline | date | NOT NULL | Required completion date |
| status | enum('open','in_progress','completed','cancelled','disputed') | NOT NULL, DEFAULT open | Lifecycle status (trigger maintained) |
| posted_at | datetime | NOT NULL, DEFAULT current_timestamp() | Date/time posted |

Table constraints: `chk_proj_budget`: `budget_min` > 0 and `budget_max` >= `budget_min`

### project_requirements

| Field | Type | Constraints | Description |
|---|---|---|---|
| project_id | int(10) unsigned | PK, FK→projects.project_id, NOT NULL | Owning project (identifying relationship) |
| requirement_no | tinyint(3) unsigned | PK, NOT NULL | Requirement number within the project (partial key) |
| requirement_text | varchar(255) | NOT NULL | Requirement statement |
| priority | enum('must','should','could') | NOT NULL, DEFAULT must | MoSCoW priority |

### project_skills

| Field | Type | Constraints | Description |
|---|---|---|---|
| project_id | int(10) unsigned | PK, FK→projects.project_id, NOT NULL | Project needing the skill |
| skill_id | smallint(5) unsigned | PK, FK→ai_skills.skill_id, NOT NULL | Required skill |
| min_proficiency | enum('beginner','intermediate','advanced','expert') | NOT NULL, DEFAULT intermediate | Minimum level required |

### project_status_history

| Field | Type | Constraints | Description |
|---|---|---|---|
| history_id | int(10) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique history row |
| project_id | int(10) unsigned | FK→projects.project_id, NOT NULL | Project tracked |
| old_status | varchar(20) | NULL | Status before change |
| new_status | varchar(20) | NOT NULL | Status after change |
| changed_at | datetime | NOT NULL, DEFAULT current_timestamp() | When it changed |
| note | varchar(255) | NULL | Reason / event |

### proposals

| Field | Type | Constraints | Description |
|---|---|---|---|
| proposal_id | int(10) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique proposal number |
| project_id | int(10) unsigned | FK→projects.project_id, NOT NULL | Project bid on |
| freelancer_id | int(10) unsigned | FK→freelancers.freelancer_id, NOT NULL | Freelancer bidding |
| cover_letter | text | NOT NULL | Freelancer's pitch |
| bid_amount | decimal(10,2) | NOT NULL | Quoted total price |
| estimated_days | smallint(5) unsigned | NOT NULL | Estimated delivery time |
| status | enum('pending','shortlisted','accepted','rejected','withdrawn') | NOT NULL, DEFAULT pending | Proposal outcome (trigger maintained on hire) |
| submitted_at | datetime | NOT NULL, DEFAULT current_timestamp() | Date/time submitted |

Table constraints: Composite UNIQUE (project_id,freelancer_id); `chk_prop_bid`: `bid_amount` > 0; `chk_prop_days`: `estimated_days` between 1 and 730

### reviews

| Field | Type | Constraints | Description |
|---|---|---|---|
| review_id | int(10) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique review number |
| assignment_id | int(10) unsigned | FK→assignments.assignment_id, NOT NULL | Completed assignment reviewed |
| reviewer_id | int(10) unsigned | FK→users.user_id, NOT NULL | User writing the review |
| reviewee_id | int(10) unsigned | FK→users.user_id, NOT NULL | User being reviewed (trigger set) |
| reviewer_role | enum('client','freelancer') | NOT NULL | Direction of review |
| rating | tinyint(3) unsigned | NOT NULL | Star rating 1-5 |
| comment | varchar(500) | NULL | Written feedback |
| created_at | datetime | NOT NULL, DEFAULT current_timestamp() | Date/time posted |

Table constraints: Composite UNIQUE (assignment_id,reviewer_role); `chk_review_rating`: `rating` between 1 and 5

### staff

| Field | Type | Constraints | Description |
|---|---|---|---|
| staff_id | int(10) unsigned | PK, FK→users.user_id, NOT NULL | Staff member (same as users.user_id) |
| full_name | varchar(100) | NOT NULL | Staff member name |
| job_title | varchar(80) | NOT NULL | Job title |
| department | enum('Operations','Finance','Support','Management','Compliance') | NOT NULL | Department |
| phone | varchar(20) | NULL | Contact number |
| hired_date | date | NOT NULL | Date joined the platform team |

### users

| Field | Type | Constraints | Description |
|---|---|---|---|
| user_id | int(10) unsigned | PK, NOT NULL, AUTO_INCREMENT | Unique account number (super-class key) |
| email | varchar(120) | UNIQUE, NOT NULL | Login email address |
| password_hash | varchar(255) | NOT NULL | bcrypt hash of the password (never plain text) |
| role | enum('admin','manager','freelancer','client') | NOT NULL | Account type: admin, manager, freelancer or client |
| account_status | enum('active','suspended','pending') | NOT NULL, DEFAULT active | Whether the account may log in |
| created_at | datetime | NOT NULL, DEFAULT current_timestamp() | Registration date/time |
| last_login | datetime | NULL | Most recent successful login |

Table constraints: `chk_users_email`: `email` like '%_@_%._%'
