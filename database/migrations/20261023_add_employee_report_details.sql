ALTER TABLE reportes_fallas
    ADD COLUMN componente_id INT NULL
        REFERENCES componentes(id) ON DELETE SET NULL,
    ADD COLUMN prioridad VARCHAR(10) NULL
        CHECK (prioridad IN ('Baja', 'Media', 'Alta'));
