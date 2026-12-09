ALTER TABLE reportes_fallas
    ADD COLUMN IF NOT EXISTS componente_id INT NULL,
    ADD COLUMN IF NOT EXISTS prioridad VARCHAR(10) NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conname = 'reportes_fallas_prioridad_check'
          AND conrelid = 'public.reportes_fallas'::regclass
    ) THEN
        ALTER TABLE public.reportes_fallas
            ADD CONSTRAINT reportes_fallas_prioridad_check
            CHECK (prioridad IS NULL OR prioridad IN ('Baja', 'Media', 'Alta'));
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conname = 'reportes_fallas_componente_id_fkey'
          AND conrelid = 'public.reportes_fallas'::regclass
    ) THEN
        ALTER TABLE public.reportes_fallas
            ADD CONSTRAINT reportes_fallas_componente_id_fkey
            FOREIGN KEY (componente_id)
            REFERENCES public.componentes (id) ON DELETE SET NULL;
    END IF;
END
$$;
