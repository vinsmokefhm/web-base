<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') return;

        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_delete_last_super_admin_role;");
        DB::unprepared(<<<SQL
CREATE TRIGGER trg_prevent_delete_last_super_admin_role
BEFORE DELETE ON user_roles
FOR EACH ROW
BEGIN
    DECLARE super_admin_role_id BIGINT;

    SELECT id INTO super_admin_role_id
    FROM roles
    WHERE name = 'super_admin'
    LIMIT 1;

    IF super_admin_role_id IS NOT NULL AND OLD.role_id = super_admin_role_id THEN
        IF (
            SELECT COUNT(DISTINCT ur.user_id)
            FROM user_roles ur
            JOIN users u ON u.id = ur.user_id
            WHERE ur.role_id = super_admin_role_id
              AND u.is_active = 1
        ) <= 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Cannot remove the last active super_admin from the system.';
        END IF;
    END IF;
END;
SQL);

        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_deactivate_last_super_admin_user;");
        DB::unprepared(<<<SQL
CREATE TRIGGER trg_prevent_deactivate_last_super_admin_user
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
    DECLARE super_admin_role_id BIGINT;

    IF OLD.is_active = 1 AND NEW.is_active = 0 THEN
        SELECT id INTO super_admin_role_id
        FROM roles
        WHERE name = 'super_admin'
        LIMIT 1;

        IF super_admin_role_id IS NOT NULL THEN
            IF EXISTS (
                SELECT 1 FROM user_roles
                WHERE user_id = OLD.id
                  AND role_id = super_admin_role_id
                LIMIT 1
            ) THEN
                IF (
                    SELECT COUNT(DISTINCT ur2.user_id)
                    FROM user_roles ur2
                    JOIN users u2 ON u2.id = ur2.user_id
                    WHERE ur2.role_id = super_admin_role_id
                      AND u2.is_active = 1
                ) <= 1 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Cannot deactivate the last active super_admin user.';
                END IF;
            END IF;
        END IF;
    END IF;
END;
SQL);

        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_delete_last_super_admin_user;");
        DB::unprepared(<<<SQL
CREATE TRIGGER trg_prevent_delete_last_super_admin_user
BEFORE DELETE ON users
FOR EACH ROW
BEGIN
    DECLARE super_admin_role_id BIGINT;

    SELECT id INTO super_admin_role_id
    FROM roles
    WHERE name = 'super_admin'
    LIMIT 1;

    IF super_admin_role_id IS NOT NULL THEN
        IF EXISTS (
            SELECT 1 FROM user_roles
            WHERE user_id = OLD.id
              AND role_id = super_admin_role_id
            LIMIT 1
        ) THEN
            IF (
                SELECT COUNT(DISTINCT ur2.user_id)
                FROM user_roles ur2
                JOIN users u2 ON u2.id = ur2.user_id
                WHERE ur2.role_id = super_admin_role_id
                  AND u2.is_active = 1
            ) <= 1 THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Cannot delete the last active super_admin user.';
            END IF;
        END IF;
    END IF;
END;
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') return;

        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_delete_last_super_admin_role;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_deactivate_last_super_admin_user;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_delete_last_super_admin_user;");
    }
};
