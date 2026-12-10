-- PART 1: Database and tables
DROP DATABASE IF EXISTS ai_freelance_platform;
CREATE DATABASE ai_freelance_platform
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE ai_freelance_platform;

-- Table: users - login accounts for every user type
CREATE TABLE users (
    user_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    email          VARCHAR(120)  NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    role           ENUM('admin','manager','freelancer','client') NOT NULL,
    account_status ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login     DATETIME      NULL,
    CONSTRAINT pk_users        PRIMARY KEY (user_id),
    CONSTRAINT uq_users_email  UNIQUE (email),
    CONSTRAINT chk_users_email CHECK (email LIKE '%_@_%._%')
) ENGINE=InnoDB;

-- Table: staff - administrative staff and managers
CREATE TABLE staff (
    staff_id    INT UNSIGNED NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    job_title   VARCHAR(80)  NOT NULL,
    department  ENUM('Operations','Finance','Support','Management','Compliance') NOT NULL,
    phone       VARCHAR(20)  NULL,
    hired_date  DATE         NOT NULL,
    CONSTRAINT pk_staff      PRIMARY KEY (staff_id),
    CONSTRAINT fk_staff_user FOREIGN KEY (staff_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Table: freelancers - freelancer profiles
CREATE TABLE freelancers (
    freelancer_id    INT UNSIGNED  NOT NULL,
    full_name        VARCHAR(100)  NOT NULL,
    phone            VARCHAR(20)   NULL,
    country          VARCHAR(60)   NOT NULL,
    city             VARCHAR(60)   NULL,
    headline         VARCHAR(150)  NOT NULL,
    bio              TEXT          NULL,
    hourly_rate      DECIMAL(10,2) NOT NULL,
    experience_years TINYINT UNSIGNED NOT NULL DEFAULT 0,
    availability     ENUM('available','busy','unavailable') NOT NULL DEFAULT 'available',
    avg_rating       DECIMAL(3,2)  NOT NULL DEFAULT 0.00,
    total_earnings   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT pk_freelancers      PRIMARY KEY (freelancer_id),
    CONSTRAINT fk_freelancers_user FOREIGN KEY (freelancer_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_fl_rate   CHECK (hourly_rate > 0),
    CONSTRAINT chk_fl_exp    CHECK (experience_years <= 60),
    CONSTRAINT chk_fl_rating CHECK (avg_rating BETWEEN 0 AND 5)
) ENGINE=InnoDB;

-- Table: clients - individual and organisation clients
CREATE TABLE clients (
    client_id      INT UNSIGNED NOT NULL,
    client_type    ENUM('individual','organization') NOT NULL,
    display_name   VARCHAR(120) NOT NULL,
    contact_person VARCHAR(100) NULL,
    phone          VARCHAR(20)  NULL,
    country        VARCHAR(60)  NOT NULL,
    city           VARCHAR(60)  NULL,
    industry       VARCHAR(80)  NULL,
    website        VARCHAR(150) NULL,
    avg_rating     DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT pk_clients      PRIMARY KEY (client_id),
    CONSTRAINT fk_clients_user FOREIGN KEY (client_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_cl_rating CHECK (avg_rating BETWEEN 0 AND 5)
) ENGINE=InnoDB;

-- Table: ai_categories - AI areas (ML, NLP, CV, ...)
CREATE TABLE ai_categories (
    category_id   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_name VARCHAR(60)  NOT NULL,
    description   VARCHAR(255) NULL,
    is_active     BOOLEAN      NOT NULL DEFAULT TRUE,
    CONSTRAINT pk_ai_categories PRIMARY KEY (category_id),
    CONSTRAINT uq_category_name UNIQUE (category_name)
) ENGINE=InnoDB;

-- Table: ai_skills - AI skills grouped by category
CREATE TABLE ai_skills (
    skill_id    SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id SMALLINT UNSIGNED NOT NULL,
    skill_name  VARCHAR(80)  NOT NULL,
    description VARCHAR(255) NULL,
    CONSTRAINT pk_ai_skills     PRIMARY KEY (skill_id),
    CONSTRAINT uq_skill_name    UNIQUE (skill_name),
    CONSTRAINT fk_skill_category FOREIGN KEY (category_id) REFERENCES ai_categories(category_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Table: freelancer_skills - skills each freelancer has (M:N)
CREATE TABLE freelancer_skills (
    freelancer_id     INT UNSIGNED      NOT NULL,
    skill_id          SMALLINT UNSIGNED NOT NULL,
    proficiency_level ENUM('beginner','intermediate','advanced','expert') NOT NULL,
    years_experience  TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    CONSTRAINT pk_freelancer_skills PRIMARY KEY (freelancer_id, skill_id),
    CONSTRAINT fk_fs_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_fs_skill FOREIGN KEY (skill_id) REFERENCES ai_skills(skill_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_fs_years CHECK (years_experience <= 60)
) ENGINE=InnoDB;

-- Table: ai_services - service catalogue
CREATE TABLE ai_services (
    service_id   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id  SMALLINT UNSIGNED NOT NULL,
    service_name VARCHAR(100)  NOT NULL,
    description  VARCHAR(255)  NULL,
    base_price   DECIMAL(10,2) NOT NULL,
    CONSTRAINT pk_ai_services      PRIMARY KEY (service_id),
    CONSTRAINT uq_service_name     UNIQUE (service_name),
    CONSTRAINT fk_service_category FOREIGN KEY (category_id) REFERENCES ai_categories(category_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_service_price CHECK (base_price > 0)
) ENGINE=InnoDB;

-- Table: freelancer_services - services each freelancer offers (M:N)
CREATE TABLE freelancer_services (
    freelancer_id INT UNSIGNED      NOT NULL,
    service_id    SMALLINT UNSIGNED NOT NULL,
    service_rate  DECIMAL(10,2)     NOT NULL,
    delivery_days SMALLINT UNSIGNED NOT NULL,
    notes         VARCHAR(255)      NULL,
    CONSTRAINT pk_freelancer_services PRIMARY KEY (freelancer_id, service_id),
    CONSTRAINT fk_fsv_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_fsv_service FOREIGN KEY (service_id) REFERENCES ai_services(service_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_fsv_rate CHECK (service_rate > 0),
    CONSTRAINT chk_fsv_days CHECK (delivery_days BETWEEN 1 AND 365)
) ENGINE=InnoDB;

-- Table: projects - AI projects posted by clients
CREATE TABLE projects (
    project_id  INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    client_id   INT UNSIGNED      NOT NULL,
    category_id SMALLINT UNSIGNED NOT NULL,
    title       VARCHAR(150)      NOT NULL,
    description TEXT              NOT NULL,
    budget_type ENUM('fixed','hourly') NOT NULL DEFAULT 'fixed',
    budget_min  DECIMAL(10,2)     NOT NULL,
    budget_max  DECIMAL(10,2)     NOT NULL,
    deadline    DATE              NOT NULL,
    status      ENUM('open','in_progress','completed','cancelled','disputed') NOT NULL DEFAULT 'open',
    posted_at   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_projects          PRIMARY KEY (project_id),
    CONSTRAINT fk_projects_client   FOREIGN KEY (client_id) REFERENCES clients(client_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_projects_category FOREIGN KEY (category_id) REFERENCES ai_categories(category_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_proj_budget CHECK (budget_min > 0 AND budget_max >= budget_min)
) ENGINE=InnoDB;

CREATE INDEX idx_projects_status   ON projects(status);
CREATE INDEX idx_projects_category ON projects(category_id);

-- Table: project_requirements - requirements of a project (weak entity)
CREATE TABLE project_requirements (
    project_id       INT UNSIGNED     NOT NULL,
    requirement_no   TINYINT UNSIGNED NOT NULL,
    requirement_text VARCHAR(255)     NOT NULL,
    priority         ENUM('must','should','could') NOT NULL DEFAULT 'must',
    CONSTRAINT pk_project_requirements PRIMARY KEY (project_id, requirement_no),
    CONSTRAINT fk_req_project FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Table: project_skills - skills a project needs (M:N)
CREATE TABLE project_skills (
    project_id      INT UNSIGNED      NOT NULL,
    skill_id        SMALLINT UNSIGNED NOT NULL,
    min_proficiency ENUM('beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'intermediate',
    CONSTRAINT pk_project_skills PRIMARY KEY (project_id, skill_id),
    CONSTRAINT fk_ps_project FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ps_skill FOREIGN KEY (skill_id) REFERENCES ai_skills(skill_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Table: proposals - freelancer bids on projects
CREATE TABLE proposals (
    proposal_id    INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    project_id     INT UNSIGNED      NOT NULL,
    freelancer_id  INT UNSIGNED      NOT NULL,
    cover_letter   TEXT              NOT NULL,
    bid_amount     DECIMAL(10,2)     NOT NULL,
    estimated_days SMALLINT UNSIGNED NOT NULL,
    status         ENUM('pending','shortlisted','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
    submitted_at   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_proposals            PRIMARY KEY (proposal_id),
    CONSTRAINT uq_proposal_once        UNIQUE (project_id, freelancer_id),
    CONSTRAINT fk_proposals_project    FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_proposals_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_prop_bid  CHECK (bid_amount > 0),
    CONSTRAINT chk_prop_days CHECK (estimated_days BETWEEN 1 AND 730)
) ENGINE=InnoDB;

CREATE INDEX idx_proposals_status ON proposals(status);

-- Table: assignments - freelancer selected for a project
CREATE TABLE assignments (
    assignment_id    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    project_id       INT UNSIGNED  NOT NULL,
    freelancer_id    INT UNSIGNED  NOT NULL,
    proposal_id      INT UNSIGNED  NOT NULL,
    agreed_amount    DECIMAL(10,2) NOT NULL,
    start_date       DATE          NOT NULL,
    due_date         DATE          NOT NULL,
    completed_date   DATE          NULL,
    progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status           ENUM('active','submitted','completed','cancelled') NOT NULL DEFAULT 'active',
    amount_paid      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_status   ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
    CONSTRAINT pk_assignments            PRIMARY KEY (assignment_id),
    CONSTRAINT uq_assignment_project     UNIQUE (project_id),
    CONSTRAINT uq_assignment_proposal    UNIQUE (proposal_id),
    CONSTRAINT fk_assignments_project    FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_assignments_freelancer FOREIGN KEY (freelancer_id) REFERENCES freelancers(freelancer_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_assignments_proposal   FOREIGN KEY (proposal_id) REFERENCES proposals(proposal_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_asg_amount   CHECK (agreed_amount > 0),
    CONSTRAINT chk_asg_dates    CHECK (due_date >= start_date),
    CONSTRAINT chk_asg_progress CHECK (progress_percent BETWEEN 0 AND 100),
    CONSTRAINT chk_asg_paid     CHECK (amount_paid >= 0 AND amount_paid <= agreed_amount)
) ENGINE=InnoDB;

-- Table: payments - client payments for assignments
CREATE TABLE payments (
    payment_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    assignment_id     INT UNSIGNED  NOT NULL,
    amount            DECIMAL(10,2) NOT NULL,
    platform_fee      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    freelancer_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_method    ENUM('card','bank_transfer','paypal','wallet') NOT NULL,
    transaction_ref   VARCHAR(40)   NOT NULL,
    payment_status    ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'completed',
    paid_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    note              VARCHAR(255)  NULL,
    CONSTRAINT pk_payments            PRIMARY KEY (payment_id),
    CONSTRAINT uq_payment_ref         UNIQUE (transaction_ref),
    CONSTRAINT fk_payments_assignment FOREIGN KEY (assignment_id) REFERENCES assignments(assignment_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_pay_amount CHECK (amount > 0),
    CONSTRAINT chk_pay_fee    CHECK (platform_fee >= 0 AND platform_fee <= amount)
) ENGINE=InnoDB;

CREATE INDEX idx_payments_paid_at ON payments(paid_at);

-- Table: reviews - client and freelancer ratings
CREATE TABLE reviews (
    review_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id    INT UNSIGNED NOT NULL,
    reviewer_id      INT UNSIGNED NOT NULL,
    reviewee_id      INT UNSIGNED NOT NULL,
    reviewer_role    ENUM('client','freelancer') NOT NULL,
    rating           TINYINT UNSIGNED NOT NULL,
    comment          VARCHAR(500) NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_reviews            PRIMARY KEY (review_id),
    CONSTRAINT uq_review_once        UNIQUE (assignment_id, reviewer_role),
    CONSTRAINT fk_reviews_assignment FOREIGN KEY (assignment_id) REFERENCES assignments(assignment_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_reviewer   FOREIGN KEY (reviewer_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_reviewee   FOREIGN KEY (reviewee_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- Table: disputes - complaints handled by staff
CREATE TABLE disputes (
    dispute_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id  INT UNSIGNED NOT NULL,
    raised_by   INT UNSIGNED NOT NULL,
    handled_by  INT UNSIGNED NULL,
    subject     VARCHAR(150) NOT NULL,
    description TEXT         NOT NULL,
    status      ENUM('open','investigating','resolved','rejected') NOT NULL DEFAULT 'open',
    resolution  VARCHAR(500) NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME     NULL,
    CONSTRAINT pk_disputes          PRIMARY KEY (dispute_id),
    CONSTRAINT fk_disputes_project  FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_disputes_raised   FOREIGN KEY (raised_by) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_disputes_staff    FOREIGN KEY (handled_by) REFERENCES staff(staff_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Table: project_status_history - log of project status changes
CREATE TABLE project_status_history (
    history_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id  INT UNSIGNED NOT NULL,
    old_status  VARCHAR(20)  NULL,
    new_status  VARCHAR(20)  NOT NULL,
    changed_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    note        VARCHAR(255) NULL,
    CONSTRAINT pk_project_status_history PRIMARY KEY (history_id),
    CONSTRAINT fk_history_project FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- PART 2: User defined functions
-- Remove old functions before re-creating them
DROP FUNCTION IF EXISTS fn_platform_fee;
DROP FUNCTION IF EXISTS fn_user_rating;
DROP FUNCTION IF EXISTS fn_outstanding_amount;
DROP FUNCTION IF EXISTS fn_skill_match_percent;
DROP FUNCTION IF EXISTS fn_client_total_spent;

DELIMITER $$

-- Function: platform fee (10% / 8% / 5%)
CREATE FUNCTION fn_platform_fee(p_amount DECIMAL(10,2))
RETURNS DECIMAL(10,2)
DETERMINISTIC
NO SQL
BEGIN
    DECLARE v_rate DECIMAL(4,3);
    IF p_amount IS NULL OR p_amount <= 0 THEN
        RETURN 0.00;
    END IF;
    SET v_rate = CASE
                    WHEN p_amount <= 1000 THEN 0.100
                    WHEN p_amount <= 5000 THEN 0.080
                    ELSE 0.050
                 END;
    RETURN ROUND(p_amount * v_rate, 2);
END$$

-- Function: average rating a user has received
CREATE FUNCTION fn_user_rating(p_user_id INT UNSIGNED)
RETURNS DECIMAL(3,2)
READS SQL DATA
BEGIN
    DECLARE v_avg DECIMAL(3,2);
    SELECT ROUND(AVG(rating), 2) INTO v_avg
    FROM reviews
    WHERE reviewee_id = p_user_id;
    RETURN IFNULL(v_avg, 0.00);
END$$

-- Function: amount still owed on an assignment
CREATE FUNCTION fn_outstanding_amount(p_assignment_id INT UNSIGNED)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
    DECLARE v_due DECIMAL(10,2);
    SELECT agreed_amount - amount_paid INTO v_due
    FROM assignments
    WHERE assignment_id = p_assignment_id;
    RETURN IFNULL(v_due, 0.00);
END$$

-- Function: % of a project's required skills a freelancer has
CREATE FUNCTION fn_skill_match_percent(p_freelancer_id INT UNSIGNED, p_project_id INT UNSIGNED)
RETURNS DECIMAL(5,2)
READS SQL DATA
BEGIN
    DECLARE v_required INT DEFAULT 0;
    DECLARE v_matched  INT DEFAULT 0;

    SELECT COUNT(*) INTO v_required
    FROM project_skills
    WHERE project_id = p_project_id;

    IF v_required = 0 THEN
        RETURN 0.00;
    END IF;

    SELECT COUNT(*) INTO v_matched
    FROM project_skills ps
    JOIN freelancer_skills fs
      ON fs.skill_id = ps.skill_id
     AND fs.freelancer_id = p_freelancer_id
    WHERE ps.project_id = p_project_id
      AND (fs.proficiency_level + 0) >= (ps.min_proficiency + 0);

    RETURN ROUND(v_matched * 100 / v_required, 2);
END$$

-- Function: total paid by a client
CREATE FUNCTION fn_client_total_spent(p_client_id INT UNSIGNED)
RETURNS DECIMAL(12,2)
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2);
    SELECT SUM(pay.amount) INTO v_total
    FROM payments pay
    JOIN assignments a ON a.assignment_id = pay.assignment_id
    JOIN projects p    ON p.project_id    = a.project_id
    WHERE p.client_id = p_client_id
      AND pay.payment_status = 'completed';
    RETURN IFNULL(v_total, 0.00);
END$$

DELIMITER ;

-- PART 3: Triggers
-- Remove old triggers before re-creating them
DROP TRIGGER IF EXISTS trg_projects_after_insert;
DROP TRIGGER IF EXISTS trg_projects_after_update;
DROP TRIGGER IF EXISTS trg_proposals_before_insert;
DROP TRIGGER IF EXISTS trg_assignments_before_insert;
DROP TRIGGER IF EXISTS trg_assignments_after_insert;
DROP TRIGGER IF EXISTS trg_assignments_before_update;
DROP TRIGGER IF EXISTS trg_assignments_after_update;
DROP TRIGGER IF EXISTS trg_payments_before_insert;
DROP TRIGGER IF EXISTS trg_payments_after_insert;
DROP TRIGGER IF EXISTS trg_payments_after_update;
DROP TRIGGER IF EXISTS trg_reviews_before_insert;
DROP TRIGGER IF EXISTS trg_reviews_after_insert;
DROP TRIGGER IF EXISTS trg_disputes_after_insert;
DROP TRIGGER IF EXISTS trg_disputes_before_update;
DROP TRIGGER IF EXISTS trg_disputes_after_update;

DELIMITER $$

-- Trigger: log a new project in the status history
CREATE TRIGGER trg_projects_after_insert
AFTER INSERT ON projects
FOR EACH ROW
BEGIN
    INSERT INTO project_status_history (project_id, old_status, new_status, changed_at, note)
    VALUES (NEW.project_id, NULL, NEW.status, NEW.posted_at, 'Project posted');
END$$

-- Trigger: log every project status change
CREATE TRIGGER trg_projects_after_update
AFTER UPDATE ON projects
FOR EACH ROW
BEGIN
    IF NOT (NEW.status <=> OLD.status) THEN
        INSERT INTO project_status_history (project_id, old_status, new_status, note)
        VALUES (NEW.project_id, OLD.status, NEW.status, 'Status changed');
    END IF;
END$$

-- Trigger: allow proposals only on open projects from active freelancers
CREATE TRIGGER trg_proposals_before_insert
BEFORE INSERT ON proposals
FOR EACH ROW
BEGIN
    DECLARE v_project_status VARCHAR(20);
    DECLARE v_account_status VARCHAR(20);

    SELECT status INTO v_project_status FROM projects WHERE project_id = NEW.project_id;
    IF v_project_status <> 'open' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposals can only be submitted to open projects.';
    END IF;

    SELECT account_status INTO v_account_status FROM users WHERE user_id = NEW.freelancer_id;
    IF v_account_status <> 'active' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Suspended or pending freelancers cannot submit proposals.';
    END IF;

    SET NEW.status = 'pending';
END$$

-- Trigger: check the proposal matches the project before assigning
CREATE TRIGGER trg_assignments_before_insert
BEFORE INSERT ON assignments
FOR EACH ROW
BEGIN
    DECLARE v_prop_project    INT UNSIGNED;
    DECLARE v_prop_freelancer INT UNSIGNED;
    DECLARE v_prop_status     VARCHAR(20);
    DECLARE v_project_status  VARCHAR(20);

    SELECT project_id, freelancer_id, status
      INTO v_prop_project, v_prop_freelancer, v_prop_status
      FROM proposals WHERE proposal_id = NEW.proposal_id;

    IF v_prop_project IS NULL
       OR v_prop_project <> NEW.project_id
       OR v_prop_freelancer <> NEW.freelancer_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposal does not match this project and freelancer.';
    END IF;

    IF v_prop_status NOT IN ('pending','shortlisted') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only pending or shortlisted proposals can be accepted.';
    END IF;

    SELECT status INTO v_project_status FROM projects WHERE project_id = NEW.project_id;
    IF v_project_status <> 'open' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A freelancer can only be assigned to an open project.';
    END IF;

    SET NEW.status = 'active', NEW.amount_paid = 0, NEW.payment_status = 'unpaid';
END$$

-- Trigger: hiring a freelancer sets project in progress and rejects other proposals
CREATE TRIGGER trg_assignments_after_insert
AFTER INSERT ON assignments
FOR EACH ROW
BEGIN
    UPDATE projects SET status = 'in_progress' WHERE project_id = NEW.project_id;

    UPDATE proposals SET status = 'accepted' WHERE proposal_id = NEW.proposal_id;

    UPDATE proposals
       SET status = 'rejected'
     WHERE project_id = NEW.project_id
       AND proposal_id <> NEW.proposal_id
       AND status IN ('pending','shortlisted');
END$$

-- Trigger: set payment status and completion details
CREATE TRIGGER trg_assignments_before_update
BEFORE UPDATE ON assignments
FOR EACH ROW
BEGIN
    SET NEW.payment_status = CASE
        WHEN NEW.amount_paid <= 0                 THEN 'unpaid'
        WHEN NEW.amount_paid <  NEW.agreed_amount THEN 'partial'
        ELSE 'paid'
    END;

    IF NEW.status = 'completed' AND OLD.status <> 'completed' THEN
        SET NEW.progress_percent = 100,
            NEW.completed_date   = IFNULL(NEW.completed_date, CURDATE());
    END IF;
END$$

-- Trigger: completing or cancelling an assignment updates the project
CREATE TRIGGER trg_assignments_after_update
AFTER UPDATE ON assignments
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        IF NEW.status = 'completed' THEN
            UPDATE projects SET status = 'completed' WHERE project_id = NEW.project_id;
        ELSEIF NEW.status = 'cancelled' THEN
            UPDATE projects SET status = 'cancelled' WHERE project_id = NEW.project_id;
        END IF;
    END IF;
END$$

-- Trigger: calculate fees and block overpayments
CREATE TRIGGER trg_payments_before_insert
BEFORE INSERT ON payments
FOR EACH ROW
BEGIN
    DECLARE v_agreed   DECIMAL(10,2);
    DECLARE v_paid     DECIMAL(10,2);
    DECLARE v_status   VARCHAR(20);

    SELECT agreed_amount, amount_paid, status
      INTO v_agreed, v_paid, v_status
      FROM assignments WHERE assignment_id = NEW.assignment_id;

    IF v_status = 'cancelled' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payments cannot be made on a cancelled assignment.';
    END IF;

    IF NEW.payment_status = 'completed' AND v_paid + NEW.amount > v_agreed THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment exceeds the outstanding amount for this assignment.';
    END IF;

    SET NEW.platform_fee      = fn_platform_fee(NEW.amount);
    SET NEW.freelancer_amount = NEW.amount - NEW.platform_fee;
END$$

-- Trigger: add the payment to amount paid and freelancer earnings
CREATE TRIGGER trg_payments_after_insert
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
    DECLARE v_freelancer INT UNSIGNED;

    IF NEW.payment_status = 'completed' THEN
        UPDATE assignments
           SET amount_paid = amount_paid + NEW.amount
         WHERE assignment_id = NEW.assignment_id;

        SELECT freelancer_id INTO v_freelancer
          FROM assignments WHERE assignment_id = NEW.assignment_id;

        UPDATE freelancers
           SET total_earnings = total_earnings + NEW.freelancer_amount
         WHERE freelancer_id = v_freelancer;
    END IF;
END$$

-- Trigger: confirm or refund a payment and adjust the balances
CREATE TRIGGER trg_payments_after_update
AFTER UPDATE ON payments
FOR EACH ROW
BEGIN
    DECLARE v_freelancer INT UNSIGNED;
    DECLARE v_sign       INT DEFAULT 0;

    IF OLD.payment_status <> 'completed' AND NEW.payment_status = 'completed' THEN
        SET v_sign = 1;
    ELSEIF OLD.payment_status = 'completed' AND NEW.payment_status IN ('refunded','failed') THEN
        SET v_sign = -1;
    END IF;

    IF v_sign <> 0 THEN
        UPDATE assignments
           SET amount_paid = amount_paid + (v_sign * NEW.amount)
         WHERE assignment_id = NEW.assignment_id;

        SELECT freelancer_id INTO v_freelancer
          FROM assignments WHERE assignment_id = NEW.assignment_id;

        UPDATE freelancers
           SET total_earnings = total_earnings + (v_sign * NEW.freelancer_amount)
         WHERE freelancer_id = v_freelancer;
    END IF;
END$$

-- Trigger: allow reviews only after completion and only by the two parties
CREATE TRIGGER trg_reviews_before_insert
BEFORE INSERT ON reviews
FOR EACH ROW
BEGIN
    DECLARE v_status     VARCHAR(20);
    DECLARE v_freelancer INT UNSIGNED;
    DECLARE v_client     INT UNSIGNED;

    SELECT a.status, a.freelancer_id, p.client_id
      INTO v_status, v_freelancer, v_client
      FROM assignments a
      JOIN projects p ON p.project_id = a.project_id
     WHERE a.assignment_id = NEW.assignment_id;

    IF v_status <> 'completed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reviews are allowed only after the assignment is completed.';
    END IF;

    IF NEW.reviewer_role = 'client' THEN
        IF NEW.reviewer_id <> v_client THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only the project client can review this freelancer.';
        END IF;
        SET NEW.reviewee_id = v_freelancer;
    ELSE
        IF NEW.reviewer_id <> v_freelancer THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only the assigned freelancer can review this client.';
        END IF;
        SET NEW.reviewee_id = v_client;
    END IF;
END$$

-- Trigger: recalculate the reviewed user's average rating
CREATE TRIGGER trg_reviews_after_insert
AFTER INSERT ON reviews
FOR EACH ROW
BEGIN
    IF NEW.reviewer_role = 'client' THEN
        UPDATE freelancers SET avg_rating = fn_user_rating(NEW.reviewee_id)
         WHERE freelancer_id = NEW.reviewee_id;
    ELSE
        UPDATE clients SET avg_rating = fn_user_rating(NEW.reviewee_id)
         WHERE client_id = NEW.reviewee_id;
    END IF;
END$$

-- Trigger: an open dispute marks the project as disputed
CREATE TRIGGER trg_disputes_after_insert
AFTER INSERT ON disputes
FOR EACH ROW
BEGIN
    UPDATE projects SET status = 'disputed'
     WHERE project_id = NEW.project_id AND status = 'in_progress';
END$$

-- Trigger: record when a dispute is closed
CREATE TRIGGER trg_disputes_before_update
BEFORE UPDATE ON disputes
FOR EACH ROW
BEGIN
    IF NEW.status IN ('resolved','rejected') AND OLD.status NOT IN ('resolved','rejected') THEN
        SET NEW.resolved_at = IFNULL(NEW.resolved_at, NOW());
    END IF;
END$$

-- Trigger: closing the last dispute restores the project status
CREATE TRIGGER trg_disputes_after_update
AFTER UPDATE ON disputes
FOR EACH ROW
BEGIN
    DECLARE v_open INT DEFAULT 0;
    DECLARE v_asg_status VARCHAR(20);

    IF NEW.status IN ('resolved','rejected') AND OLD.status NOT IN ('resolved','rejected') THEN
        SELECT COUNT(*) INTO v_open FROM disputes
         WHERE project_id = NEW.project_id AND status IN ('open','investigating');

        IF v_open = 0 THEN
            SELECT status INTO v_asg_status FROM assignments WHERE project_id = NEW.project_id;
            UPDATE projects
               SET status = CASE WHEN v_asg_status = 'completed' THEN 'completed' ELSE 'in_progress' END
             WHERE project_id = NEW.project_id AND status = 'disputed';
        END IF;
    END IF;
END$$

DELIMITER ;

-- PART 4: Views
-- View: proposals, assignments and earnings per freelancer
CREATE OR REPLACE VIEW vw_freelancer_project_summary AS
SELECT
    f.freelancer_id,
    f.full_name,
    f.country,
    f.hourly_rate,
    f.avg_rating,
    u.account_status,
    (SELECT COUNT(*) FROM proposals pr WHERE pr.freelancer_id = f.freelancer_id)              AS total_proposals,
    COUNT(a.assignment_id)                                                                    AS total_assignments,
    SUM(CASE WHEN a.status = 'active'    THEN 1 ELSE 0 END)                                   AS active_assignments,
    SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END)                                   AS completed_assignments,
    IFNULL(SUM(a.agreed_amount), 0)                                                           AS total_contract_value,
    f.total_earnings
FROM freelancers f
JOIN users u            ON u.user_id = f.freelancer_id
LEFT JOIN assignments a ON a.freelancer_id = f.freelancer_id
GROUP BY f.freelancer_id, f.full_name, f.country, f.hourly_rate, f.avg_rating,
         u.account_status, f.total_earnings;

-- View: projects and spending per client
CREATE OR REPLACE VIEW vw_client_project_summary AS
SELECT
    c.client_id,
    c.display_name,
    c.client_type,
    c.country,
    c.industry,
    c.avg_rating,
    COUNT(p.project_id)                                              AS total_projects,
    SUM(CASE WHEN p.status = 'open'        THEN 1 ELSE 0 END)        AS open_projects,
    SUM(CASE WHEN p.status = 'in_progress' THEN 1 ELSE 0 END)        AS in_progress_projects,
    SUM(CASE WHEN p.status = 'completed'   THEN 1 ELSE 0 END)        AS completed_projects,
    fn_client_total_spent(c.client_id)                               AS total_spent
FROM clients c
LEFT JOIN projects p ON p.client_id = c.client_id
GROUP BY c.client_id, c.display_name, c.client_type, c.country, c.industry, c.avg_rating;

-- View: agreed, paid and outstanding amounts per project
CREATE OR REPLACE VIEW vw_project_payment_summary AS
SELECT
    p.project_id,
    p.title,
    c.display_name                          AS client_name,
    f.full_name                             AS freelancer_name,
    a.assignment_id,
    a.agreed_amount,
    a.amount_paid,
    fn_outstanding_amount(a.assignment_id)  AS outstanding_amount,
    a.payment_status,
    a.status                                AS assignment_status,
    IFNULL(SUM(CASE WHEN pay.payment_status = 'completed' THEN pay.platform_fee END), 0) AS platform_fees,
    COUNT(pay.payment_id)                   AS payment_count,
    MAX(pay.paid_at)                        AS last_payment_at
FROM assignments a
JOIN projects p       ON p.project_id    = a.project_id
JOIN clients c        ON c.client_id     = p.client_id
JOIN freelancers f    ON f.freelancer_id = a.freelancer_id
LEFT JOIN payments pay ON pay.assignment_id = a.assignment_id
GROUP BY p.project_id, p.title, c.display_name, f.full_name, a.assignment_id,
         a.agreed_amount, a.amount_paid, a.payment_status, a.status;

-- View: services, freelancers offering them and average rates
CREATE OR REPLACE VIEW vw_ai_service_report AS
SELECT
    cat.category_id,
    cat.category_name,
    s.service_id,
    s.service_name,
    s.base_price,
    COUNT(fs.freelancer_id)              AS freelancers_offering,
    ROUND(AVG(fs.service_rate), 2)       AS avg_service_rate,
    MIN(fs.service_rate)                 AS min_service_rate,
    MAX(fs.service_rate)                 AS max_service_rate,
    (SELECT COUNT(*) FROM projects p WHERE p.category_id = cat.category_id) AS category_projects
FROM ai_services s
JOIN ai_categories cat            ON cat.category_id = s.category_id
LEFT JOIN freelancer_services fs  ON fs.service_id   = s.service_id
GROUP BY cat.category_id, cat.category_name, s.service_id, s.service_name, s.base_price;

-- View: open projects with required skills (job board)
CREATE OR REPLACE VIEW vw_open_projects AS
SELECT
    p.project_id,
    p.title,
    p.description,
    cat.category_name,
    c.display_name    AS client_name,
    c.avg_rating      AS client_rating,
    p.budget_type,
    p.budget_min,
    p.budget_max,
    p.deadline,
    p.posted_at,
    (SELECT GROUP_CONCAT(sk.skill_name ORDER BY sk.skill_name SEPARATOR ', ')
       FROM project_skills ps JOIN ai_skills sk ON sk.skill_id = ps.skill_id
      WHERE ps.project_id = p.project_id)                        AS required_skills,
    (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposal_count
FROM projects p
JOIN ai_categories cat ON cat.category_id = p.category_id
JOIN clients c         ON c.client_id     = p.client_id
WHERE p.status = 'open';

-- View: payments and platform revenue per month
CREATE OR REPLACE VIEW vw_monthly_revenue AS
SELECT
    DATE_FORMAT(paid_at, '%Y-%m')  AS revenue_month,
    COUNT(*)                       AS payment_count,
    SUM(amount)                    AS gross_volume,
    SUM(platform_fee)              AS platform_revenue,
    SUM(freelancer_amount)         AS freelancer_payouts
FROM payments
WHERE payment_status = 'completed'
GROUP BY DATE_FORMAT(paid_at, '%Y-%m');

-- PART 5: Stored procedures
-- Remove old procedures before re-creating them
DROP PROCEDURE IF EXISTS sp_register_project;
DROP PROCEDURE IF EXISTS sp_accept_proposal;
DROP PROCEDURE IF EXISTS sp_record_payment;
DROP PROCEDURE IF EXISTS sp_complete_assignment;
DROP PROCEDURE IF EXISTS sp_find_freelancers_by_skills;
DROP PROCEDURE IF EXISTS sp_freelancer_report;
DROP PROCEDURE IF EXISTS sp_revenue_report;

DELIMITER $$

-- Procedure: create a project with its skills and requirements
CREATE PROCEDURE sp_register_project(
    IN p_client_id    INT UNSIGNED,
    IN p_category_id  SMALLINT UNSIGNED,
    IN p_title        VARCHAR(150),
    IN p_description  TEXT,
    IN p_budget_type  VARCHAR(10),
    IN p_budget_min   DECIMAL(10,2),
    IN p_budget_max   DECIMAL(10,2),
    IN p_deadline     DATE,
    IN p_skill_ids    VARCHAR(255),
    IN p_requirements TEXT
)
BEGIN
    DECLARE v_project_id INT UNSIGNED;
    DECLARE v_list  TEXT;
    DECLARE v_item  VARCHAR(255);
    DECLARE v_no    TINYINT UNSIGNED DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_deadline <= CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Project deadline must be a future date.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM clients c JOIN users u ON u.user_id = c.client_id
                   WHERE c.client_id = p_client_id AND u.account_status = 'active') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Client account not found or not active.';
    END IF;

    START TRANSACTION;

    INSERT INTO projects (client_id, category_id, title, description, budget_type,
                          budget_min, budget_max, deadline)
    VALUES (p_client_id, p_category_id, TRIM(p_title), p_description, p_budget_type,
            p_budget_min, p_budget_max, p_deadline);
    SET v_project_id = LAST_INSERT_ID();

    SET v_list = TRIM(IFNULL(p_skill_ids, ''));
    WHILE v_list <> '' DO
        SET v_item = TRIM(SUBSTRING_INDEX(v_list, ',', 1));
        IF v_item <> '' THEN
            INSERT INTO project_skills (project_id, skill_id)
            VALUES (v_project_id, CAST(v_item AS UNSIGNED))
            ON DUPLICATE KEY UPDATE skill_id = skill_id;
        END IF;
        IF LOCATE(',', v_list) = 0 THEN
            SET v_list = '';
        ELSE
            SET v_list = TRIM(SUBSTRING(v_list, LOCATE(',', v_list) + 1));
        END IF;
    END WHILE;

    SET v_list = TRIM(IFNULL(p_requirements, ''));
    WHILE v_list <> '' DO
        SET v_item = TRIM(SUBSTRING_INDEX(v_list, '|', 1));
        IF v_item <> '' THEN
            SET v_no = v_no + 1;
            INSERT INTO project_requirements (project_id, requirement_no, requirement_text)
            VALUES (v_project_id, v_no, v_item);
        END IF;
        IF LOCATE('|', v_list) = 0 THEN
            SET v_list = '';
        ELSE
            SET v_list = TRIM(SUBSTRING(v_list, LOCATE('|', v_list) + 1));
        END IF;
    END WHILE;

    COMMIT;
    SELECT v_project_id AS project_id;
END$$

-- Procedure: client hires a freelancer from a proposal
CREATE PROCEDURE sp_accept_proposal(
    IN p_proposal_id INT UNSIGNED,
    IN p_client_id   INT UNSIGNED
)
BEGIN
    DECLARE v_project_id    INT UNSIGNED;
    DECLARE v_freelancer_id INT UNSIGNED;
    DECLARE v_bid           DECIMAL(10,2);
    DECLARE v_days          SMALLINT UNSIGNED;
    DECLARE v_owner         INT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT pr.project_id, pr.freelancer_id, pr.bid_amount, pr.estimated_days, p.client_id
      INTO v_project_id, v_freelancer_id, v_bid, v_days, v_owner
      FROM proposals pr
      JOIN projects p ON p.project_id = pr.project_id
     WHERE pr.proposal_id = p_proposal_id;

    IF v_project_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposal not found.';
    END IF;
    IF v_owner <> p_client_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'You can only accept proposals on your own projects.';
    END IF;

    START TRANSACTION;
    INSERT INTO assignments (project_id, freelancer_id, proposal_id, agreed_amount,
                             start_date, due_date)
    VALUES (v_project_id, v_freelancer_id, p_proposal_id, v_bid,
            CURDATE(), DATE_ADD(CURDATE(), INTERVAL v_days DAY));
    COMMIT;

    SELECT LAST_INSERT_ID() AS assignment_id;
END$$

-- Procedure: record a payment and return the new balance
CREATE PROCEDURE sp_record_payment(
    IN p_assignment_id INT UNSIGNED,
    IN p_amount        DECIMAL(10,2),
    IN p_method        VARCHAR(20),
    IN p_note          VARCHAR(255)
)
BEGIN
    DECLARE v_payment_id INT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_amount IS NULL OR p_amount <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment amount must be greater than zero.';
    END IF;

    START TRANSACTION;
    INSERT INTO payments (assignment_id, amount, payment_method, transaction_ref, payment_status, note)
    VALUES (p_assignment_id, p_amount, p_method,
            CONCAT('TXN-', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), '-', LPAD(FLOOR(RAND() * 100000), 5, '0')),
            'completed', p_note);
    SET v_payment_id = LAST_INSERT_ID();
    COMMIT;

    SELECT v_payment_id AS payment_id,
           fn_outstanding_amount(p_assignment_id) AS outstanding_amount;
END$$

-- Procedure: mark an assignment as completed
CREATE PROCEDURE sp_complete_assignment(IN p_assignment_id INT UNSIGNED)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM assignments
                   WHERE assignment_id = p_assignment_id AND status IN ('active','submitted')) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only active or submitted assignments can be completed.';
    END IF;

    UPDATE assignments
       SET status = 'completed', completed_date = CURDATE()
     WHERE assignment_id = p_assignment_id;

    SELECT assignment_id, status, completed_date, payment_status
      FROM assignments WHERE assignment_id = p_assignment_id;
END$$

-- Procedure: rank freelancers for a project by skill match
CREATE PROCEDURE sp_find_freelancers_by_skills(IN p_project_id INT UNSIGNED)
BEGIN
    SELECT f.freelancer_id,
           f.full_name,
           f.headline,
           f.country,
           f.hourly_rate,
           f.avg_rating,
           f.availability,
           fn_skill_match_percent(f.freelancer_id, p_project_id) AS match_percent,
           GROUP_CONCAT(CONCAT(sk.skill_name, ' (', fs.proficiency_level, ')')
                        ORDER BY sk.skill_name SEPARATOR ', ') AS matching_skills
      FROM freelancers f
      JOIN users u              ON u.user_id = f.freelancer_id AND u.account_status = 'active'
      JOIN freelancer_skills fs ON fs.freelancer_id = f.freelancer_id
      JOIN project_skills ps    ON ps.skill_id = fs.skill_id AND ps.project_id = p_project_id
      JOIN ai_skills sk         ON sk.skill_id = fs.skill_id
     GROUP BY f.freelancer_id, f.full_name, f.headline, f.country,
              f.hourly_rate, f.avg_rating, f.availability
     ORDER BY match_percent DESC, f.avg_rating DESC, f.hourly_rate ASC;
END$$

-- Procedure: report of a freelancer's projects, payments and ratings
CREATE PROCEDURE sp_freelancer_report(IN p_freelancer_id INT UNSIGNED)
BEGIN
    SELECT p.project_id,
           p.title,
           c.display_name                        AS client_name,
           a.start_date,
           a.due_date,
           a.completed_date,
           a.status                              AS assignment_status,
           a.agreed_amount,
           a.amount_paid,
           fn_outstanding_amount(a.assignment_id) AS outstanding,
           (SELECT IFNULL(SUM(freelancer_amount), 0) FROM payments
             WHERE assignment_id = a.assignment_id AND payment_status = 'completed') AS net_received,
           r.rating                              AS client_rating,
           r.comment                             AS client_comment
      FROM assignments a
      JOIN projects p  ON p.project_id = a.project_id
      JOIN clients c   ON c.client_id  = p.client_id
      LEFT JOIN reviews r ON r.assignment_id = a.assignment_id AND r.reviewer_role = 'client'
     WHERE a.freelancer_id = p_freelancer_id
     ORDER BY a.start_date DESC;
END$$

-- Procedure: revenue by month and category for a date range
CREATE PROCEDURE sp_revenue_report(IN p_from DATE, IN p_to DATE)
BEGIN
    IF p_from > p_to THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Start date must be before end date.';
    END IF;

    SELECT DATE_FORMAT(pay.paid_at, '%Y-%m') AS revenue_month,
           cat.category_name,
           COUNT(pay.payment_id)             AS payments,
           SUM(pay.amount)                   AS gross_volume,
           SUM(pay.platform_fee)             AS platform_revenue,
           SUM(pay.freelancer_amount)        AS freelancer_payouts
      FROM payments pay
      JOIN assignments a     ON a.assignment_id = pay.assignment_id
      JOIN projects p        ON p.project_id    = a.project_id
      JOIN ai_categories cat ON cat.category_id = p.category_id
     WHERE pay.payment_status = 'completed'
       AND DATE(pay.paid_at) BETWEEN p_from AND p_to
     GROUP BY DATE_FORMAT(pay.paid_at, '%Y-%m'), cat.category_name
     ORDER BY revenue_month, platform_revenue DESC;
END$$

DELIMITER ;

-- PART 6: Sample data
-- Shared bcrypt hash used for all sample account passwords
SET @pwd = '$2y$10$MKzfJi0gyN1ob4EMTPmO7e0nGkZn3dLLzNw4Z/bHV63rVd/DNztlW';

-- Sample data: users
INSERT INTO users (user_id, email, password_hash, role, account_status, created_at, last_login) VALUES
( 1, 'admin@aifreelance.lk',            @pwd, 'admin',      'active', '2025-11-01 09:00:00', '2026-12-07 08:45:00'),
( 2, 'dilani.admin@aifreelance.lk',     @pwd, 'admin',      'active', '2025-11-03 09:00:00', '2026-12-06 10:10:00'),
( 3, 'sahan.support@aifreelance.lk',    @pwd, 'admin',      'active', '2025-11-05 09:00:00', '2026-12-05 14:20:00'),
( 4, 'meena.support@aifreelance.lk',    @pwd, 'admin',      'active', '2025-11-10 09:00:00', '2026-12-04 11:00:00'),
( 5, 'roshan.finance@aifreelance.lk',   @pwd, 'admin',      'active', '2025-11-12 09:00:00', '2026-12-01 16:30:00'),
( 6, 'hiruni.compliance@aifreelance.lk',@pwd, 'admin',      'active', '2025-12-01 09:00:00', '2026-11-28 09:15:00'),
( 7, 'manager@aifreelance.lk',          @pwd, 'manager',    'active', '2025-11-01 09:00:00', '2026-12-07 09:30:00'),
( 8, 'chamara.ops@aifreelance.lk',      @pwd, 'manager',    'active', '2025-11-15 09:00:00', '2026-12-03 13:00:00'),
( 9, 'anjali.finance@aifreelance.lk',   @pwd, 'manager',    'active', '2026-01-05 09:00:00', '2026-12-02 10:45:00'),
(10, 'kevin.strategy@aifreelance.lk',   @pwd, 'manager',    'active', '2026-02-01 09:00:00', '2026-11-30 15:00:00'),
(11, 'nimal.perera@gmail.com',          @pwd, 'freelancer', 'active', '2025-12-10 10:00:00', '2026-12-07 07:50:00'),
(12, 'aisha.khan@outlook.com',          @pwd, 'freelancer', 'active', '2025-12-12 11:00:00', '2026-12-06 18:20:00'),
(13, 'daniel.smith@protonmail.com',     @pwd, 'freelancer', 'active', '2025-12-15 12:00:00', '2026-12-05 20:05:00'),
(14, 'sachini.fernando@gmail.com',      @pwd, 'freelancer', 'active', '2025-12-20 09:30:00', '2026-12-04 08:00:00'),
(15, 'ravi.kumar@yahoo.com',            @pwd, 'freelancer', 'active', '2026-01-02 14:00:00', '2026-12-03 12:40:00'),
(16, 'maria.garcia@gmail.com',          @pwd, 'freelancer', 'active', '2026-01-05 16:00:00', '2026-12-06 09:10:00'),
(17, 'kasun.jayawardena@gmail.com',     @pwd, 'freelancer', 'active', '2026-01-08 08:45:00', '2026-12-07 06:30:00'),
(18, 'emily.chen@outlook.com',          @pwd, 'freelancer', 'active', '2026-01-10 10:15:00', '2026-12-02 22:00:00'),
(19, 'tharindu.silva@gmail.com',        @pwd, 'freelancer', 'active', '2026-01-15 13:20:00', '2026-11-29 19:30:00'),
(20, 'oliver.brown@gmail.com',          @pwd, 'freelancer', 'active', '2026-01-18 07:00:00', '2026-12-01 05:15:00'),
(21, 'fatima.alsayed@outlook.com',      @pwd, 'freelancer', 'active', '2026-01-22 11:40:00', '2026-12-05 17:45:00'),
(22, 'lucas.martin@free.fr',            @pwd, 'freelancer', 'active', '2026-01-25 15:10:00', '2026-09-14 10:00:00'),
(23, 'projects@dialoganalytics.lk',     @pwd, 'client',     'active', '2025-12-05 09:00:00', '2026-12-06 11:30:00'),
(24, 'it@mediscanhealth.co.uk',         @pwd, 'client',     'active', '2025-12-08 10:00:00', '2026-12-05 09:20:00'),
(25, 'john.carter@gmail.com',           @pwd, 'client',     'active', '2025-12-18 15:00:00', '2026-12-04 21:10:00'),
(26, 'tech@greenleafagri.lk',           @pwd, 'client',     'active', '2026-01-03 09:30:00', '2026-12-01 10:00:00'),
(27, 'data@finedgecapital.sg',          @pwd, 'client',     'active', '2026-01-09 08:00:00', '2026-12-07 08:15:00'),
(28, 'priya.nair@gmail.com',            @pwd, 'client',     'active', '2026-01-20 18:00:00', '2026-11-27 20:00:00'),
(29, 'analytics@retailhub.lk',          @pwd, 'client',     'active', '2026-02-01 09:00:00', '2026-12-03 14:50:00'),
(30, 'innovation@saferoad.de',          @pwd, 'client',     'active', '2026-02-10 08:30:00', '2026-12-02 09:40:00'),
(31, 'sophie.laurent@outlook.com',      @pwd, 'client',     'active', '2026-03-01 12:00:00', '2026-11-20 16:00:00'),
(32, 'admin@edusmart.lk',               @pwd, 'client',     'active', '2026-03-15 10:00:00', '2026-12-06 13:25:00');

-- Sample data: staff
INSERT INTO staff (staff_id, full_name, job_title, department, phone, hired_date) VALUES
( 1, 'Dasun Jayathilaka',   'System Administrator',        'Operations', '+94771234501', '2025-11-01'),
( 2, 'Dilani Rathnayake',  'Platform Administrator',      'Operations', '+94771234502', '2025-11-03'),
( 3, 'Sahan Wickramasinghe','Support Officer',            'Support',    '+94771234503', '2025-11-05'),
( 4, 'Meena Rajapaksha',   'Dispute Resolution Officer',  'Support',    '+94771234504', '2025-11-10'),
( 5, 'Roshan De Silva',    'Payments Administrator',      'Finance',    '+94771234505', '2025-11-12'),
( 6, 'Hiruni Senanayake',  'Compliance Officer',          'Compliance', '+94771234506', '2025-12-01'),
( 7, 'Asanka Bandara',     'Platform Manager',            'Management', '+94771234507', '2025-11-01'),
( 8, 'Chamara Herath',     'Operations Manager',          'Management', '+94771234508', '2025-11-15'),
( 9, 'Anjali Mendis',      'Finance Manager',             'Finance',    '+94771234509', '2026-01-05'),
(10, 'Kevin Fernando',     'Head of Strategy',            'Management', '+94771234510', '2026-02-01');

-- Sample data: freelancers
INSERT INTO freelancers (freelancer_id, full_name, phone, country, city, headline, bio, hourly_rate, experience_years, availability) VALUES
(11, 'Nimal Perera',      '+94712345611', 'Sri Lanka', 'Colombo',    'NLP & LLM Engineer',                'Builds multilingual chatbots and RAG assistants for Sinhala, Tamil and English.', 35.00,  6, 'busy'),
(12, 'Aisha Khan',        '+923001234512','Pakistan',  'Lahore',     'Computer Vision Specialist',        'Object detection and medical imaging with PyTorch and OpenCV.',                    30.00,  5, 'busy'),
(13, 'Daniel Smith',      '+447700900113','United Kingdom','Manchester','Senior Machine Learning Engineer','Classical ML, churn and forecasting models for retail and telecom.',             55.00,  9, 'available'),
(14, 'Sachini Fernando',  '+94712345614', 'Sri Lanka', 'Kandy',      'Data Analyst & BI Developer',       'Turns raw data into Power BI dashboards and forecasts.',                           22.00,  3, 'available'),
(15, 'Ravi Kumar',        '+919812345615','India',     'Bangalore',  'Deep Learning Researcher',          'CNN and transformer models, published in medical imaging.',                        40.00,  7, 'available'),
(16, 'Maria Garcia',      '+34612345616', 'Spain',     'Madrid',     'Generative AI & Prompt Engineer',   'LLM fine-tuning, prompt design and retrieval augmented generation.',               45.00,  4, 'available'),
(17, 'Kasun Jayawardena', '+94712345617', 'Sri Lanka', 'Galle',      'MLOps Engineer',                    'Docker, Kubernetes and CI/CD pipelines for ML models.',                           32.00,  5, 'busy'),
(18, 'Emily Chen',        '+6581234518',  'Singapore', 'Singapore',  'Speech & Audio AI Engineer',        'ASR and voice assistants for education and customer service.',                    60.00,  8, 'busy'),
(19, 'Tharindu Silva',    '+94712345619', 'Sri Lanka', 'Colombo',    'Junior ML Developer',               'Recent graduate focused on scikit-learn and text classification.',                15.00,  1, 'available'),
(20, 'Oliver Brown',      '+61412345620', 'Australia', 'Sydney',     'Reinforcement Learning Expert',     'RL for pricing, robotics simulation and game agents.',                            65.00, 10, 'available'),
(21, 'Fatima Al-Sayed',   '+971501234521','United Arab Emirates','Dubai','Arabic & English NLP Engineer', 'Sentiment analysis and NER for social media and government.',                    38.00,  6, 'available'),
(22, 'Lucas Martin',      '+33612345622', 'France',    'Lyon',       'Forecasting & Analytics Consultant','Time series forecasting for supply chain.',                                       42.00,  6, 'unavailable');

-- Sample data: clients
INSERT INTO clients (client_id, client_type, display_name, contact_person, phone, country, city, industry, website) VALUES
(23, 'organization', 'Dialog Analytics (Pvt) Ltd', 'Ruwan Wijesinghe', '+94112345623', 'Sri Lanka',      'Colombo',    'Telecommunications', 'https://dialoganalytics.lk'),
(24, 'organization', 'MediScan Health Ltd',        'Sarah Thompson',   '+442071234524','United Kingdom', 'London',     'Healthcare',         'https://mediscanhealth.co.uk'),
(25, 'individual',   'John Carter',                NULL,               '+15125550125', 'United States',  'Austin',     'E-commerce',         NULL),
(26, 'organization', 'GreenLeaf Agritech',         'Pradeep Kumara',   '+94372234526', 'Sri Lanka',      'Kurunegala', 'Agriculture',        'https://greenleafagri.lk'),
(27, 'organization', 'FinEdge Capital Pte Ltd',    'Wei Ling Tan',     '+6562345627',  'Singapore',      'Singapore',  'Finance',            'https://finedgecapital.sg'),
(28, 'individual',   'Priya Nair',                 NULL,               '+919845012328','India',          'Kochi',      'Education',          NULL),
(29, 'organization', 'RetailHub Lanka',            'Nadeesha Peiris',  '+94112345629', 'Sri Lanka',      'Colombo',    'Retail',             'https://retailhub.lk'),
(30, 'organization', 'SafeRoad Logistics GmbH',    'Jonas Weber',      '+49301234530', 'Germany',        'Berlin',     'Logistics',          'https://saferoad.de'),
(31, 'individual',   'Sophie Laurent',             NULL,               '+14165550131', 'Canada',         'Toronto',    'Media',              NULL),
(32, 'organization', 'EduSmart Academy',           'Chathura Dias',    '+94312345632', 'Sri Lanka',      'Negombo',    'Education',          'https://edusmart.lk');

-- Sample data: ai_categories
INSERT INTO ai_categories (category_id, category_name, description) VALUES
( 1, 'Machine Learning',            'Supervised and unsupervised predictive models'),
( 2, 'Deep Learning',               'Neural networks including CNNs, RNNs and transformers'),
( 3, 'Natural Language Processing', 'Text understanding, chatbots, sentiment and NER'),
( 4, 'Computer Vision',             'Image and video recognition, detection and segmentation'),
( 5, 'Generative AI',               'Large language models, RAG and content generation'),
( 6, 'Data Analytics',              'Dashboards, BI, statistics and forecasting'),
( 7, 'Reinforcement Learning',      'Agents that learn by reward, optimisation and control'),
( 8, 'MLOps',                       'Deploying, monitoring and scaling ML models'),
( 9, 'Speech & Audio AI',           'Speech recognition, synthesis and audio analysis'),
(10, 'AI Consulting & Strategy',    'AI readiness, roadmaps and ethics reviews');

-- Sample data: ai_skills
INSERT INTO ai_skills (skill_id, category_id, skill_name, description) VALUES
( 1, 1, 'Python for ML',                 'NumPy, pandas and ML workflows in Python'),
( 2, 1, 'Scikit-learn',                  'Classical ML algorithms and pipelines'),
( 3, 1, 'XGBoost & Gradient Boosting',   'Boosted tree models for tabular data'),
( 4, 2, 'TensorFlow / Keras',            'Building and training neural networks in TensorFlow'),
( 5, 2, 'PyTorch',                       'Research and production deep learning with PyTorch'),
( 6, 3, 'Hugging Face Transformers',     'Pre-trained transformer models for NLP'),
( 7, 3, 'Text Classification',           'Sentiment, topic and intent classification'),
( 8, 3, 'Named Entity Recognition',      'Extracting entities from unstructured text'),
( 9, 4, 'OpenCV',                        'Classical image processing and video handling'),
(10, 4, 'Object Detection (YOLO)',       'Real-time object detection models'),
(11, 4, 'Image Segmentation',            'Semantic and instance segmentation (U-Net, Mask R-CNN)'),
(12, 5, 'Prompt Engineering',            'Designing prompts and evaluation for LLMs'),
(13, 5, 'LLM Fine-tuning',               'LoRA / full fine-tuning of large language models'),
(14, 5, 'RAG Pipelines',                 'Retrieval augmented generation with vector databases'),
(15, 6, 'SQL & Data Wrangling',          'Cleaning, joining and transforming data'),
(16, 6, 'Power BI / Tableau',            'Interactive business dashboards'),
(17, 6, 'Time Series Forecasting',       'ARIMA, Prophet and LSTM forecasting'),
(18, 7, 'Reinforcement Learning (Gym)',  'Policy and value based RL agents'),
(19, 8, 'Docker & Kubernetes for ML',    'Containerised model serving and scaling'),
(20, 9, 'Speech Recognition (ASR)',      'Whisper / wav2vec speech-to-text systems');

-- Sample data: freelancer_skills
INSERT INTO freelancer_skills (freelancer_id, skill_id, proficiency_level, years_experience) VALUES
(11, 1,'expert',6),(11, 6,'expert',4),(11, 7,'advanced',5),(11,12,'advanced',2),(11,13,'advanced',2),(11,14,'expert',2),
(12, 1,'advanced',5),(12, 5,'advanced',4),(12, 9,'expert',5),(12,10,'expert',4),(12,11,'advanced',3),
(13, 1,'expert',9),(13, 2,'expert',9),(13, 3,'expert',7),(13,15,'advanced',8),(13,17,'advanced',5),
(14, 1,'intermediate',2),(14,15,'expert',3),(14,16,'expert',3),(14,17,'intermediate',2),
(15, 1,'expert',7),(15, 4,'expert',6),(15, 5,'expert',5),(15,11,'advanced',4),(15,13,'intermediate',1),
(16, 6,'advanced',3),(16,12,'expert',3),(16,13,'advanced',2),(16,14,'advanced',2),
(17, 1,'advanced',5),(17, 5,'intermediate',2),(17,15,'advanced',4),(17,19,'expert',5),
(18, 1,'expert',8),(18, 5,'advanced',6),(18, 6,'advanced',4),(18,20,'expert',7),
(19, 1,'intermediate',1),(19, 2,'intermediate',1),(19, 7,'beginner',1),(19,15,'intermediate',1),
(20, 1,'expert',10),(20, 4,'advanced',6),(20, 5,'expert',7),(20,18,'expert',8),
(21, 1,'advanced',6),(21, 6,'advanced',4),(21, 7,'expert',6),(21, 8,'expert',5),
(22, 3,'advanced',5),(22,15,'advanced',6),(22,16,'intermediate',3),(22,17,'expert',6);

-- Sample data: ai_services
INSERT INTO ai_services (service_id, category_id, service_name, description, base_price) VALUES
( 1, 1, 'Predictive Model Development',   'End-to-end predictive model on client data',            800.00),
( 2, 2, 'Custom Neural Network Design',   'Architecture design and training of a deep network',    1500.00),
( 3, 3, 'Chatbot Development',            'Rule + ML chatbot integrated with web or WhatsApp',      1200.00),
( 4, 3, 'Sentiment Analysis Solution',    'Sentiment classifier with reporting dashboard',          600.00),
( 5, 4, 'Image Recognition System',       'Image classification / detection model and API',        1400.00),
( 6, 4, 'Video Analytics Pipeline',       'Real-time video detection and alerting',                 2000.00),
( 7, 5, 'LLM Fine-tuning Service',        'Fine-tune an open LLM on domain data',                   2500.00),
( 8, 5, 'RAG Knowledge Assistant',        'Question answering assistant over company documents',    1800.00),
( 9, 6, 'Business Dashboard & Analytics', 'KPI dashboard in Power BI or Tableau',                   700.00),
(10, 6, 'Sales Forecasting Model',        'Time series forecasting of sales or demand',             900.00),
(11, 8, 'ML Model Deployment',            'Containerise, deploy and monitor an existing model',     1000.00),
(12, 9, 'Voice Assistant Integration',    'Speech recognition and voice interface',                 1600.00);

-- Sample data: freelancer_services
INSERT INTO freelancer_services (freelancer_id, service_id, service_rate, delivery_days, notes) VALUES
(11, 3, 1100.00, 14, 'Sinhala / Tamil / English support'),
(11, 8, 1700.00, 21, 'Includes vector DB setup'),
(11, 7, 2400.00, 30, 'LoRA fine-tuning on GPU cloud'),
(12, 5, 1300.00, 20, 'YOLOv8 based'),
(12, 6, 1900.00, 30, 'Edge device deployment available'),
(13, 1,  900.00, 14, 'Includes model explainability report'),
(13,10,  950.00, 14, NULL),
(14, 9,  650.00, 10, 'Power BI with monthly refresh'),
(14,10,  800.00, 14, NULL),
(15, 2, 1500.00, 25, 'Research-grade experiments'),
(15, 5, 1350.00, 21, NULL),
(16, 7, 2600.00, 28, NULL),
(16, 8, 1800.00, 18, 'LangChain or LlamaIndex'),
(16, 3, 1250.00, 15, 'LLM powered chatbot'),
(17,11,  950.00, 10, 'AWS, GCP or on-premise Kubernetes'),
(18,12, 1700.00, 25, 'Whisper based ASR'),
(18, 4,  700.00, 10, NULL),
(19, 4,  450.00, 12, 'Student-friendly pricing'),
(19, 9,  500.00, 10, NULL),
(20, 2, 1800.00, 30, NULL),
(20, 1, 1000.00, 14, NULL),
(21, 4,  650.00, 10, 'Arabic and English'),
(21, 3, 1150.00, 18, NULL),
(22,10, 1000.00, 14, NULL),
(22, 9,  750.00, 12, NULL);

-- Sample data: projects
INSERT INTO projects (project_id, client_id, category_id, title, description, budget_type, budget_min, budget_max, deadline, posted_at) VALUES
( 1, 23, 3, 'Trilingual Customer Support Chatbot',          'Chatbot that answers billing and package questions in Sinhala, Tamil and English.', 'fixed', 1000, 1500, '2026-03-15', '2026-01-10 09:00:00'),
( 2, 24, 4, 'Chest X-ray Anomaly Detection',                 'Detect common anomalies in chest X-rays to assist radiologists.',                  'fixed', 2000, 3500, '2026-04-10', '2026-01-18 10:30:00'),
( 3, 25, 1, 'Customer Churn Prediction Model',               'Predict which online store customers are likely to churn next month.',             'fixed',  700, 1200, '2026-03-10', '2026-02-02 14:00:00'),
( 4, 26, 4, 'Crop Disease Detection from Leaf Images',       'Mobile-friendly model that identifies paddy and tea leaf diseases.',              'fixed', 1200, 2000, '2026-04-01', '2026-02-14 08:15:00'),
( 5, 27, 6, 'Loan Demand Forecasting Dashboard',             'Forecast monthly loan applications and show results in Power BI.',                'fixed',  900, 1500, '2026-04-20', '2026-03-01 11:00:00'),
( 6, 28, 5, 'RAG-based AI Tutor for Course Notes',           'Students ask questions and receive answers grounded in uploaded course notes.',    'fixed', 1500, 2500, '2026-05-15', '2026-03-20 19:00:00'),
( 7, 29, 6, 'Retail Sales Forecasting for 40 Outlets',       'Weekly sales forecasts per outlet to plan stock.',                                 'fixed',  800, 1300, '2026-05-10', '2026-04-05 09:45:00'),
( 8, 30, 4, 'Driver Drowsiness Detection Video Analytics',   'Detect drowsy drivers from in-cab cameras and raise alerts.',                     'fixed', 2000, 3000, '2027-01-20', '2026-09-25 08:00:00'),
( 9, 31, 3, 'Sentiment Analysis of Social Media Comments',   'Classify YouTube and Instagram comments into positive, neutral and negative.',    'fixed',  500,  900, '2026-06-05', '2026-05-10 16:20:00'),
(10, 32, 9, 'Voice Assistant for Student Enquiries',         'Voice bot that answers admission and timetable questions.',                       'fixed', 1500, 2500, '2027-01-31', '2026-10-05 10:00:00'),
(11, 23, 8, 'Deploy Recommendation Model to Kubernetes',     'Containerise an existing recommendation model and set up monitoring.',             'fixed',  800, 1200, '2026-12-31', '2026-11-01 09:00:00'),
(12, 27, 5, 'Fine-tune LLM for Financial Report Summaries',  'Fine-tune an open-source LLM to summarise quarterly reports.',                     'fixed', 3000, 5500, '2027-02-15', '2026-11-05 13:30:00'),
(13, 25, 1, 'Product Recommendation Engine',                 'Personalised product recommendations for an online store.',                       'hourly',1500, 2500, '2027-02-28', '2026-11-20 15:00:00'),
(14, 24, 2, 'Medical Image Segmentation Prototype',          'Segment tumours in MRI scans for a research prototype.',                          'fixed', 2500, 4000, '2027-03-15', '2026-11-25 09:30:00'),
(15, 29, 7, 'Dynamic Pricing with Reinforcement Learning',   'RL agent that recommends daily prices for perishable goods.',                     'fixed', 2500, 3500, '2027-03-31', '2026-12-01 10:00:00'),
(16, 26, 6, 'Farm Yield Analytics Dashboard',                'Dashboard combining rainfall and yield data for 20 farms.',                       'fixed',  600, 1000, '2026-08-30', '2026-06-20 08:00:00');

-- Sample data: project_requirements
INSERT INTO project_requirements (project_id, requirement_no, requirement_text, priority) VALUES
( 1,1,'Support Sinhala, Tamil and English input','must'),
( 1,2,'Integrate with the existing web live-chat widget','must'),
( 1,3,'Hand over to a human agent when confidence is low','should'),
( 2,1,'Minimum 90% sensitivity on the validation set','must'),
( 2,2,'Provide heatmaps explaining each prediction','should'),
( 3,1,'Use the last 24 months of order data','must'),
( 3,2,'Deliver a feature importance report','should'),
( 4,1,'Model must run offline on Android phones','must'),
( 4,2,'Cover at least 8 disease classes','must'),
( 5,1,'Forecast 6 months ahead','must'),
( 5,2,'Dashboard refreshes automatically each month','could'),
( 6,1,'Answers must cite the source page','must'),
( 6,2,'Support PDF and PowerPoint uploads','should'),
( 7,1,'Forecast per outlet per week','must'),
( 7,2,'MAPE below 12%','should'),
( 8,1,'Process 25 frames per second on an edge device','must'),
( 8,2,'Send SMS alert to fleet manager','should'),
( 9,1,'Support English and Sinhala-English code-mixed text','must'),
(10,1,'Understand Sri Lankan English accents','must'),
(10,2,'Integrate with the student information system','should'),
(11,1,'Zero-downtime rolling deployments','must'),
(11,2,'Prometheus + Grafana monitoring','should'),
(12,1,'Summaries no longer than 300 words','must'),
(12,2,'Model hosted inside the client VPC','must'),
(13,1,'Real-time recommendations under 200 ms','must'),
(14,1,'Dice score above 0.80','must'),
(15,1,'Simulation environment using two years of sales data','must'),
(16,1,'Combine rainfall API with farm records','must');

-- Sample data: project_skills
INSERT INTO project_skills (project_id, skill_id, min_proficiency) VALUES
( 1, 6,'advanced'),( 1, 7,'intermediate'),( 1,12,'intermediate'),
( 2, 5,'advanced'),( 2,10,'intermediate'),( 2,11,'advanced'),
( 3, 1,'intermediate'),( 3, 2,'advanced'),( 3, 3,'intermediate'),
( 4, 5,'intermediate'),( 4, 9,'advanced'),( 4,10,'advanced'),
( 5,15,'intermediate'),( 5,16,'advanced'),( 5,17,'intermediate'),
( 6, 6,'intermediate'),( 6,12,'advanced'),( 6,14,'advanced'),
( 7, 3,'intermediate'),( 7,15,'intermediate'),( 7,17,'advanced'),
( 8, 5,'intermediate'),( 8, 9,'advanced'),( 8,10,'advanced'),
( 9, 1,'intermediate'),( 9, 6,'intermediate'),( 9, 7,'advanced'),
(10, 6,'intermediate'),(10,20,'advanced'),
(11, 1,'intermediate'),(11,19,'advanced'),
(12, 6,'advanced'),(12,12,'intermediate'),(12,13,'advanced'),
(13, 1,'intermediate'),(13, 2,'intermediate'),(13,15,'intermediate'),
(14, 4,'intermediate'),(14, 5,'advanced'),(14,11,'advanced'),
(15, 1,'advanced'),(15,18,'advanced'),
(16,15,'intermediate'),(16,16,'intermediate');

-- Sample data: proposals
INSERT INTO proposals (proposal_id, project_id, freelancer_id, cover_letter, bid_amount, estimated_days, submitted_at) VALUES
( 1, 1,11,'I have built two Sinhala chatbots for telcos and can reuse a tested intent pipeline.',      1350,30,'2026-01-11 10:00:00'),
( 2, 1,21,'Strong multilingual NLP background; I can deliver a transformer-based bot.',                1200,35,'2026-01-12 12:30:00'),
( 3, 1,16,'LLM-powered chatbot with guardrails and analytics.',                                         1450,25,'2026-01-13 09:15:00'),
( 4, 2,12,'Medical imaging experience with YOLO and U-Net, including explainability heatmaps.',        3200,45,'2026-01-19 08:00:00'),
( 5, 2,15,'Published research on chest X-ray classification.',                                          3400,50,'2026-01-20 14:45:00'),
( 6, 3,13,'Nine years building churn models; XGBoost with SHAP explanations.',                          1100,21,'2026-02-03 11:20:00'),
( 7, 3,19,'Junior developer offering a low-cost logistic regression baseline.',                          750,30,'2026-02-03 18:00:00'),
( 8, 3,20,'Can deliver quickly with a stacked ensemble.',                                               1150,18,'2026-02-04 07:30:00'),
( 9, 4,15,'Will train a MobileNet model and convert it to TensorFlow Lite.',                            1800,30,'2026-02-15 10:10:00'),
(10, 4,12,'YOLO-based leaf disease detector with an Android demo app.',                                 1900,28,'2026-02-16 09:00:00'),
(11, 5,14,'Power BI specialist; Prophet forecasts embedded in the dashboard.',                          1200,25,'2026-03-02 13:00:00'),
(12, 5,22,'Forecasting consultant with banking experience.',                                            1400,20,'2026-03-02 16:40:00'),
(13, 5,19,'Simple dashboard with moving-average forecasts.',                                             900,30,'2026-03-03 10:00:00'),
(14, 6,16,'RAG with source citations using LlamaIndex and a vector database.',                          2300,35,'2026-03-21 09:30:00'),
(15, 6,11,'Built a document assistant for a university last year.',                                     2400,30,'2026-03-22 11:00:00'),
(16, 7,13,'Hierarchical forecasting per outlet using LightGBM.',                                        1250,20,'2026-04-06 10:00:00'),
(17, 7,14,'Prophet forecasts with Power BI front end.',                                                 1000,25,'2026-04-06 15:30:00'),
(18, 7,22,'Retail demand forecasting is my speciality.',                                                1200,18,'2026-04-07 08:00:00'),
(19, 8,12,'Edge-optimised YOLO model with eye-closure tracking and SMS alerts.',                        2800,95,'2026-09-26 09:00:00'),
(20, 8,15,'CNN-LSTM model for temporal drowsiness cues.',                                               2900,90,'2026-09-27 12:00:00'),
(21, 9,21,'Code-mixed sentiment model fine-tuned on local data.',                                         850,14,'2026-05-11 10:30:00'),
(22, 9,19,'Budget option using classical ML.',                                                            600,20,'2026-05-11 20:00:00'),
(23, 9,11,'Transformer model with Sinhala-English support.',                                              900,10,'2026-05-12 08:45:00'),
(24,10,18,'Whisper fine-tuned for Sri Lankan English with a dialog manager.',                           2200,92,'2026-10-06 09:00:00'),
(25,10,21,'Voice bot with Arabic and English expertise, adaptable to local accents.',                   2000,95,'2026-10-07 11:30:00'),
(26,11,17,'Helm charts, rolling updates and Grafana dashboards.',                                       1000,40,'2026-11-02 10:00:00'),
(27,11,20,'Can deploy with Kubeflow.',                                                                  1150,30,'2026-11-02 14:00:00'),
(28,12,11,'LoRA fine-tuning of Llama on financial data, deployed in your VPC.',                         5000,76,'2026-11-06 09:00:00'),
(29,12,16,'Full fine-tuning with evaluation suite.',                                                    5400,70,'2026-11-06 16:00:00'),
(30,13,13,'Collaborative filtering + content model with A/B testing plan.',                             2000,30,'2026-11-21 10:00:00'),
(31,13,19,'Item-based recommendation engine at an affordable rate.',                                    1500,40,'2026-11-22 09:30:00'),
(32,13,17,'Recommendation engine with containerised real-time serving.',                                1900,35,'2026-11-23 12:00:00'),
(33,14,15,'U-Net and nnU-Net experiments on your MRI dataset.',                                         2600,45,'2026-11-26 08:00:00'),
(34,14,12,'Mask R-CNN segmentation with a review UI.',                                                  2750,40,'2026-11-27 10:00:00'),
(35,15,20,'PPO-based pricing agent trained in a custom simulator.',                                     3000,50,'2026-12-02 07:00:00'),
(36,15,13,'Contextual bandit approach as a lower-risk alternative.',                                    2600,45,'2026-12-03 11:00:00'),
(37,16,14,'Power BI dashboard with rainfall API integration.',                                           900,20,'2026-06-21 09:00:00');

-- Sample data: assignments
INSERT INTO assignments (assignment_id, project_id, freelancer_id, proposal_id, agreed_amount, start_date, due_date, progress_percent) VALUES
( 1, 1,11, 1,1350,'2026-01-20','2026-02-19',  0),
( 2, 2,12, 4,3200,'2026-01-28','2026-03-14',  0),
( 3, 3,13, 6,1100,'2026-02-10','2026-03-03',  0),
( 4, 4,15, 9,1800,'2026-02-22','2026-03-24',  0),
( 5, 5,14,11,1200,'2026-03-08','2026-04-02',  0),
( 6, 6,16,14,2300,'2026-03-28','2026-05-02',  0),
( 7, 7,13,16,1250,'2026-04-12','2026-05-02',  0),
( 8, 8,12,19,2800,'2026-10-05','2027-01-08', 55),
( 9, 9,21,21, 850,'2026-05-18','2026-06-01',  0),
(10,10,18,24,2200,'2026-10-20','2027-01-20', 35),
(11,11,17,26,1000,'2026-11-10','2026-12-20', 90),
(12,12,11,28,5000,'2026-11-15','2027-01-30', 40);

-- Sample data: payments
INSERT INTO payments (payment_id, assignment_id, amount, payment_method, transaction_ref, payment_status, paid_at, note) VALUES
( 1, 1, 500.00,'card',         'TXN-20260125-0001','completed','2026-01-25 10:00:00','Deposit'),
( 2, 1, 850.00,'card',         'TXN-20260220-0002','completed','2026-02-20 11:30:00','Final payment'),
( 3, 2,1600.00,'bank_transfer','TXN-20260205-0003','completed','2026-02-05 09:00:00','50% milestone'),
( 4, 2,1600.00,'bank_transfer','TXN-20260315-0004','completed','2026-03-15 09:00:00','Final 50%'),
( 5, 3,1100.00,'paypal',       'TXN-20260304-0005','completed','2026-03-04 18:20:00','Full payment'),
( 6, 4, 900.00,'bank_transfer','TXN-20260301-0006','completed','2026-03-01 10:15:00','Milestone 1'),
( 7, 4, 900.00,'bank_transfer','TXN-20260325-0007','completed','2026-03-25 10:15:00','Milestone 2'),
( 8, 5,1200.00,'card',         'TXN-20260403-0008','completed','2026-04-03 14:00:00','Full payment'),
( 9, 6,1000.00,'paypal',       'TXN-20260405-0009','completed','2026-04-05 20:00:00','Deposit'),
(10, 6,1300.00,'paypal',       'TXN-20260504-0010','completed','2026-05-04 20:00:00','Final payment'),
(11, 7,1250.00,'bank_transfer','TXN-20260503-0011','completed','2026-05-03 09:40:00','Full payment'),
(12, 8,1000.00,'bank_transfer','TXN-20261008-0012','completed','2026-10-08 08:30:00','Upfront deposit'),
(13, 9, 850.00,'card',         'TXN-20260602-0013','completed','2026-06-02 12:10:00','Full payment'),
(14,10, 700.00,'wallet',       'TXN-20261022-0014','completed','2026-10-22 10:00:00','Deposit'),
(15,10, 500.00,'bank_transfer','TXN-20261201-0015','pending',  '2026-12-01 09:00:00','Milestone 2 awaiting bank clearance'),
(16,11, 500.00,'card',         'TXN-20261112-0016','completed','2026-11-12 15:00:00','50% deposit'),
(17,12, 300.00,'card',         'TXN-20261117-0017','failed',   '2026-11-17 13:00:00','Card declined'),
(18,12,2000.00,'bank_transfer','TXN-20261118-0018','completed','2026-11-18 13:30:00','40% deposit');

-- Sample workflow: mark finished assignments as completed
UPDATE assignments SET status = 'completed', completed_date = '2026-02-18' WHERE assignment_id = 1;
UPDATE assignments SET status = 'completed', completed_date = '2026-03-12' WHERE assignment_id = 2;
UPDATE assignments SET status = 'completed', completed_date = '2026-03-02' WHERE assignment_id = 3;
UPDATE assignments SET status = 'completed', completed_date = '2026-03-23' WHERE assignment_id = 4;
UPDATE assignments SET status = 'completed', completed_date = '2026-04-01' WHERE assignment_id = 5;
UPDATE assignments SET status = 'completed', completed_date = '2026-05-01' WHERE assignment_id = 6;
UPDATE assignments SET status = 'completed', completed_date = '2026-05-02' WHERE assignment_id = 7;
UPDATE assignments SET status = 'completed', completed_date = '2026-06-01' WHERE assignment_id = 9;
UPDATE assignments SET status = 'submitted' WHERE assignment_id = 11;

-- Sample data: reviews
INSERT INTO reviews (review_id, assignment_id, reviewer_id, reviewee_id, reviewer_role, rating, comment, created_at) VALUES
( 1, 1,23,11,'client',    5,'Excellent trilingual bot, delivered a day early.',                '2026-02-21 10:00:00'),
( 2, 1,11,23,'freelancer',5,'Clear requirements and quick feedback.',                          '2026-02-21 18:00:00'),
( 3, 2,24,12,'client',    5,'Very accurate model and great heatmaps.',                         '2026-03-16 09:00:00'),
( 4, 2,12,24,'freelancer',4,'Good client, data access took a while.',                         '2026-03-16 15:00:00'),
( 5, 3,25,13,'client',    4,'Solid model, documentation could be longer.',                     '2026-03-05 12:00:00'),
( 6, 3,13,25,'freelancer',5,'Pleasant to work with and paid promptly.',                        '2026-03-05 20:00:00'),
( 7, 4,26,15,'client',    5,'Works offline on our field officers'' phones. Brilliant.',        '2026-03-26 08:30:00'),
( 8, 4,15,26,'freelancer',4,'Interesting project, labelled data needed cleaning.',             '2026-03-26 11:00:00'),
( 9, 5,27,14,'client',    4,'Useful dashboard, minor formatting fixes needed.',                '2026-04-04 10:00:00'),
(10, 5,14,27,'freelancer',5,'Very professional finance team.',                                 '2026-04-04 17:00:00'),
(11, 6,28,16,'client',    5,'My students love the AI tutor.',                                  '2026-05-05 19:30:00'),
(12, 6,16,28,'freelancer',5,'Great communication throughout.',                                 '2026-05-06 09:00:00'),
(13, 7,29,13,'client',    5,'Forecasts already reduced our stock-outs.',                       '2026-05-04 10:00:00'),
(14, 7,13,29,'freelancer',4,'Good client, some outlet data was missing.',                      '2026-05-04 13:00:00'),
(15, 9,31,21,'client',    4,'Accurate on English, Sinhala-English could improve.',             '2026-06-03 14:00:00'),
(16, 9,21,31,'freelancer',5,'Friendly and fair client.',                                       '2026-06-03 18:30:00');

-- Sample data: disputes
INSERT INTO disputes (dispute_id, project_id, raised_by, handled_by, subject, description, status, resolution, created_at, resolved_at) VALUES
( 1, 1,11, 3,'Delayed final payment',              'Final payment was not released 5 days after delivery.',            'resolved','Client released payment after admin reminder.',         '2026-02-19 09:00:00','2026-02-20 12:00:00'),
( 2, 2,24, 4,'Accuracy below agreed threshold',    'Initial model reached 86% sensitivity instead of 90%.',             'resolved','Freelancer retrained the model; 92% achieved.',         '2026-03-05 10:00:00','2026-03-11 16:00:00'),
( 3, 3,13, 4,'Scope creep',                        'Client requested a dashboard that was not in the original scope.', 'resolved','Agreed to deliver dashboard as a separate project.',    '2026-02-25 11:00:00','2026-02-27 09:00:00'),
( 4, 4,15, 3,'Unlabelled images supplied',         'A third of the images had no disease labels.',                      'rejected','Labelling responsibility was stated in the proposal.',  '2026-03-05 08:00:00','2026-03-07 10:00:00'),
( 5, 5,27, 4,'Dashboard missing KPI',              'Approval-rate KPI not shown on the dashboard.',                     'rejected','KPI was not part of the agreed requirements.',          '2026-03-30 14:00:00','2026-04-01 09:00:00'),
( 6, 6,16, 3,'Client unresponsive',                'No reply from the client for 12 days during testing.',              'resolved','Client responded; deadline extended by one week.',      '2026-04-20 09:00:00','2026-04-22 10:00:00'),
( 7, 7,29, 4,'Late delivery',                      'Forecasts delivered two days after the agreed date.',               'resolved','Freelancer offered extra validation report; accepted.', '2026-05-03 08:00:00','2026-05-03 17:00:00'),
( 8, 9,31, 3,'Code-mixed language support',        'Model performs poorly on Sinhala-English comments.',                'rejected','Performance met the agreed minimum accuracy.',          '2026-06-02 15:00:00','2026-06-04 11:00:00'),
( 9, 8,12, 4,'Hardware changed mid-project',       'Client switched to different in-cab cameras after kickoff.',        'investigating', NULL,                                              '2026-11-15 10:00:00', NULL),
(10,10,32, NULL,'Accent recognition issues',       'Voice assistant fails on several regional accents in testing.',     'open',    NULL,                                                    '2026-12-02 11:00:00', NULL);

-- Sample workflow: resolve dispute 9 (project 8 returns to in progress)
UPDATE disputes
   SET status = 'resolved',
       resolution = 'Client agreed to a 2-week extension and supplied sample footage from new cameras.'
 WHERE dispute_id = 9;

-- Sample workflow: admin actions (shortlist, withdraw, cancel, suspend)
UPDATE proposals SET status = 'shortlisted' WHERE proposal_id IN (30, 33);
UPDATE proposals SET status = 'withdrawn'   WHERE proposal_id = 37;
UPDATE projects  SET status = 'cancelled'   WHERE project_id  = 16;
UPDATE users     SET account_status = 'suspended' WHERE user_id = 22;

-- PART 7: Security accounts
-- Application account: data access and routines only, no structure changes
DROP USER IF EXISTS 'aifp_app'@'localhost';
CREATE USER 'aifp_app'@'localhost' IDENTIFIED BY 'ChangeMe#2026';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE
    ON ai_freelance_platform.* TO 'aifp_app'@'localhost';

-- Reporting account: read-only access to the views
DROP USER IF EXISTS 'aifp_report'@'localhost';
CREATE USER 'aifp_report'@'localhost' IDENTIFIED BY 'ChangeMe#Report2026';
GRANT SELECT ON ai_freelance_platform.vw_freelancer_project_summary TO 'aifp_report'@'localhost';
GRANT SELECT ON ai_freelance_platform.vw_client_project_summary     TO 'aifp_report'@'localhost';
GRANT SELECT ON ai_freelance_platform.vw_project_payment_summary    TO 'aifp_report'@'localhost';
GRANT SELECT ON ai_freelance_platform.vw_ai_service_report          TO 'aifp_report'@'localhost';
GRANT SELECT ON ai_freelance_platform.vw_monthly_revenue            TO 'aifp_report'@'localhost';

FLUSH PRIVILEGES;
