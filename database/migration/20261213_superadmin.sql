-- El rol se asigna por separado al ID verificado de cada instalación.
SET @crear_rol = IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal' AND COLUMN_NAME = 'es_superadmin'),
    'SELECT 1',
    'ALTER TABLE personal ADD COLUMN es_superadmin TINYINT(1) NOT NULL DEFAULT 0'
);
PREPARE crear_rol FROM @crear_rol;
EXECUTE crear_rol;
DEALLOCATE PREPARE crear_rol;
