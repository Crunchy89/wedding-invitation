<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Creates MySQL triggers and stored procedure for the demo.
 */
class CreateTriggersAndProcedures extends Migration
{
    public function up()
    {
        // Drop if re-running
        $this->db->query('DROP TRIGGER IF EXISTS trg_rsvps_after_insert');
        $this->db->query('DROP TRIGGER IF EXISTS trg_gifts_before_update');
        $this->db->query('DROP PROCEDURE IF EXISTS sp_rsvp_summary');

        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_rsvps_after_insert
AFTER INSERT ON rsvps
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (wedding_id, entity, entity_id, action, details, created_at)
    VALUES (
        NEW.wedding_id,
        'rsvp',
        NEW.id,
        'created',
        CONCAT('RSVP by ', NEW.name, ' attendance=', NEW.attendance, ' guests=', NEW.guest_count),
        NOW()
    );

    INSERT INTO wedding_stats (wedding_id, rsvp_yes_count, rsvp_no_count, rsvp_maybe_count, seats_reserved, gifts_confirmed_sum, updated_at)
    VALUES (NEW.wedding_id, 0, 0, 0, 0, 0, NOW())
    ON DUPLICATE KEY UPDATE updated_at = NOW();

    IF NEW.attendance = 'yes' THEN
        UPDATE wedding_stats
        SET rsvp_yes_count = rsvp_yes_count + 1,
            seats_reserved = seats_reserved + NEW.guest_count,
            updated_at = NOW()
        WHERE wedding_id = NEW.wedding_id;
    ELSEIF NEW.attendance = 'no' THEN
        UPDATE wedding_stats
        SET rsvp_no_count = rsvp_no_count + 1,
            updated_at = NOW()
        WHERE wedding_id = NEW.wedding_id;
    ELSE
        UPDATE wedding_stats
        SET rsvp_maybe_count = rsvp_maybe_count + 1,
            updated_at = NOW()
        WHERE wedding_id = NEW.wedding_id;
    END IF;
END
SQL);

        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_gifts_before_update
BEFORE UPDATE ON gifts
FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status THEN
        IF NOT (
            (OLD.status = 'pending' AND NEW.status IN ('confirmed', 'rejected'))
        ) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Illegal gift status transition. Only pending → confirmed/rejected allowed.';
        END IF;
    END IF;
END
SQL);

        $this->db->query(<<<'SQL'
CREATE PROCEDURE sp_rsvp_summary(IN p_wedding_id INT)
BEGIN
    SELECT
        w.id AS wedding_id,
        CONCAT(w.groom_name, ' & ', w.bride_name) AS couple,
        COALESCE(SUM(CASE WHEN r.attendance = 'yes' THEN 1 ELSE 0 END), 0) AS attending,
        COALESCE(SUM(CASE WHEN r.attendance = 'no' THEN 1 ELSE 0 END), 0) AS not_attending,
        COALESCE(SUM(CASE WHEN r.attendance = 'maybe' THEN 1 ELSE 0 END), 0) AS maybe_attending,
        COALESCE(SUM(CASE WHEN r.attendance = 'yes' THEN r.guest_count ELSE 0 END), 0) AS total_seats,
        w.guest_capacity,
        (SELECT COALESCE(SUM(g.amount), 0) FROM gifts g WHERE g.wedding_id = w.id AND g.status = 'confirmed') AS confirmed_gifts_sum,
        (SELECT COUNT(*) FROM gifts g2 WHERE g2.wedding_id = w.id AND g2.status = 'pending') AS pending_gifts
    FROM weddings w
    LEFT JOIN rsvps r ON r.wedding_id = w.id
    WHERE w.id = p_wedding_id
    GROUP BY w.id, w.groom_name, w.bride_name, w.guest_capacity;
END
SQL);
    }

    public function down()
    {
        $this->db->query('DROP TRIGGER IF EXISTS trg_rsvps_after_insert');
        $this->db->query('DROP TRIGGER IF EXISTS trg_gifts_before_update');
        $this->db->query('DROP PROCEDURE IF EXISTS sp_rsvp_summary');
    }
}
