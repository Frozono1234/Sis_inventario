ALTER TABLE public.equipos
    ADD COLUMN IF NOT EXISTS serial_bien VARCHAR(100);

ALTER TABLE public.componentes
    ADD COLUMN IF NOT EXISTS serial_bien VARCHAR(100);

ALTER TABLE public.dispositivos_red
    ADD COLUMN IF NOT EXISTS serial_bien VARCHAR(100);

CREATE UNIQUE INDEX IF NOT EXISTS equipos_serial_bien_key
    ON public.equipos (serial_bien);

CREATE UNIQUE INDEX IF NOT EXISTS componentes_serial_bien_key
    ON public.componentes (serial_bien);

CREATE UNIQUE INDEX IF NOT EXISTS dispositivos_red_serial_bien_key
    ON public.dispositivos_red (serial_bien);
