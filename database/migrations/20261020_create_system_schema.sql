CREATE TABLE IF NOT EXISTS public.roles (
    id INTEGER NOT NULL PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS public.departamentos (
    id INTEGER NOT NULL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    creado_en TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.usuarios (
    id INTEGER NOT NULL PRIMARY KEY,
    cedula VARCHAR(20) NOT NULL UNIQUE,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    correo VARCHAR(150) UNIQUE,
    clave VARCHAR(255) NOT NULL,
    rol_id INTEGER NOT NULL,
    departamento_id INTEGER,
    activo BOOLEAN DEFAULT TRUE,
    creado_en TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.equipos (
    id INTEGER NOT NULL PRIMARY KEY,
    serial_bien VARCHAR(100) UNIQUE,
    marca VARCHAR(50) NOT NULL,
    modelo VARCHAR(50) NOT NULL,
    tipo_equipo VARCHAR(50) NOT NULL,
    estado VARCHAR(50) DEFAULT 'Bueno',
    departamento_id INTEGER,
    empleado_asignado_id INTEGER,
    observaciones TEXT,
    creado_en TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.componentes (
    id INTEGER NOT NULL PRIMARY KEY,
    serial_bien VARCHAR(100) UNIQUE,
    tipo VARCHAR(50) NOT NULL,
    marca VARCHAR(50) NOT NULL,
    modelo VARCHAR(100),
    especificaciones TEXT,
    equipo_id INTEGER,
    estado VARCHAR(50) DEFAULT 'Disponible',
    creado_en TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.dispositivos_red (
    id INTEGER NOT NULL PRIMARY KEY,
    serial_bien VARCHAR(100) UNIQUE,
    tipo VARCHAR(50) NOT NULL,
    marca VARCHAR(50) NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    puertos INTEGER,
    especificaciones TEXT,
    departamento_id INTEGER,
    estado VARCHAR(50) DEFAULT 'Operativo',
    creado_en TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.historial_movimientos (
    id INTEGER NOT NULL PRIMARY KEY,
    equipo_id INTEGER,
    dispositivo_red_id INTEGER,
    usuario_accion_id INTEGER NOT NULL,
    tipo_movimiento VARCHAR(50) NOT NULL,
    descripcion TEXT NOT NULL,
    fecha_movimiento TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.reportes_fallas (
    id INTEGER NOT NULL PRIMARY KEY,
    equipo_id INTEGER,
    dispositivo_red_id INTEGER,
    usuario_reporta_id INTEGER NOT NULL,
    tecnico_asignado_id INTEGER,
    tipo_falla VARCHAR(50) NOT NULL,
    descripcion_falla TEXT NOT NULL,
    solucion_tecnica TEXT,
    estado VARCHAR(50) DEFAULT 'Pendiente',
    fecha_reporte TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    fecha_resolucion TIMESTAMP WITHOUT TIME ZONE,
    componente_id INTEGER,
    prioridad VARCHAR(10),
    CONSTRAINT reportes_fallas_prioridad_check
        CHECK (prioridad IS NULL OR prioridad IN ('Baja', 'Media', 'Alta'))
);

CREATE TABLE IF NOT EXISTS public.password_resets (
    id BIGINT NOT NULL PRIMARY KEY,
    usuario_id INTEGER NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at TIMESTAMP WITH TIME ZONE NOT NULL,
    creado_en TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.password_reset_rate_limits (
    key_hash CHAR(64) NOT NULL PRIMARY KEY,
    window_started_at TIMESTAMP WITH TIME ZONE NOT NULL,
    attempt_count INTEGER NOT NULL CHECK (attempt_count > 0)
);

CREATE TABLE IF NOT EXISTS public.t_bien_clasificacion (
    id_clas INTEGER NOT NULL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    fecha_creacion TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.t_bienes_tipos_esp (
    id_esp INTEGER NOT NULL PRIMARY KEY,
    id_clasificacion INTEGER NOT NULL,
    no_tipo_espe INTEGER NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    fecha_creacion TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.t_bienes_tipos_detalle (
    id_detalle INTEGER NOT NULL PRIMARY KEY,
    id_tipo_clas INTEGER NOT NULL,
    id_tipo_especifico INTEGER NOT NULL,
    no_tipo_detalle INTEGER NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    fecha_creacion TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.t_bienes (
    id INTEGER NOT NULL PRIMARY KEY,
    codigo_bien VARCHAR(50) NOT NULL UNIQUE,
    codigo_interno_bien VARCHAR(50),
    id_clas INTEGER NOT NULL,
    id_esp INTEGER NOT NULL,
    id_detalle INTEGER NOT NULL,
    categoria_general VARCHAR(100),
    subcategoria VARCHAR(150),
    categoria_especifica VARCHAR(150),
    numero_serie VARCHAR(100),
    marca VARCHAR(100),
    modelo VARCHAR(100),
    color VARCHAR(50),
    anio_fabricacion INTEGER,
    serial_carroceria VARCHAR(100),
    serial_motor VARCHAR(100),
    placa VARCHAR(20),
    anio_construccion INTEGER,
    edad_construccion INTEGER,
    numero_contrato_inmueble VARCHAR(100),
    rif_comodatario VARCHAR(30),
    estado_ocupacion VARCHAR(50),
    area_construccion NUMERIC(12, 2),
    unidad_medida_construccion VARCHAR(20),
    area_terreno NUMERIC(12, 2),
    unidad_medida_terreno VARCHAR(20),
    uso_actual VARCHAR(150),
    fecha_inicio_contrato DATE,
    fecha_fin_contrato DATE,
    oficina_registro_inmueble VARCHAR(150),
    fecha_registro_inmueble DATE,
    numero_registro_inmueble VARCHAR(100),
    tomo VARCHAR(50),
    folio VARCHAR(50),
    linderos_norte TEXT,
    linderos_sur TEXT,
    linderos_este TEXT,
    linderos_oeste TEXT,
    coordenadas_ubicacion VARCHAR(150),
    pais VARCHAR(100) DEFAULT 'Venezuela',
    estado VARCHAR(100),
    municipio VARCHAR(100),
    parroquia VARCHAR(100),
    urbanizacion_sector VARCHAR(150),
    avenida_calle VARCHAR(150),
    casa_edificio VARCHAR(150),
    piso VARCHAR(50),
    localizacion VARCHAR(150),
    estado_operativo VARCHAR(30) NOT NULL DEFAULT 'OPERATIVO'
        CHECK (
            estado_operativo IN (
                'OPERATIVO',
                'MANTENIMIENTO',
                'INOPERATIVO',
                'DESINCORPORADO'
            )
        ),
    ubicacion_actual VARCHAR(150),
    sede VARCHAR(100),
    unidad_administrativa VARCHAR(150),
    responsable_cedula VARCHAR(30),
    responsable_nombre VARCHAR(150),
    estado_uso_bien VARCHAR(50),
    condicion_fisica VARCHAR(50),
    forma_adquisicion VARCHAR(100),
    fecha_adquisicion DATE,
    fecha_ingreso DATE DEFAULT CURRENT_DATE,
    no_documento VARCHAR(100),
    valor_adquisicion NUMERIC(15, 2),
    moneda VARCHAR(15) DEFAULT 'VES',
    observaciones TEXT,
    usuario_registro VARCHAR(100),
    fecha_registro TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.t_bienes_asignaciones (
    id_asignacion INTEGER NOT NULL PRIMARY KEY,
    id_bien INTEGER NOT NULL,
    sede_estacion VARCHAR(100),
    dpto_ofic VARCHAR(150),
    cedula_custodio VARCHAR(30) NOT NULL,
    nombre_custodio VARCHAR(150) NOT NULL,
    ubicacion_departamento VARCHAR(150),
    estado_asignacion VARCHAR(50) DEFAULT 'ACTIVA',
    fecha_asignacion DATE DEFAULT CURRENT_DATE,
    documento_acta VARCHAR(100),
    observacion TEXT,
    usuario_registro VARCHAR(100)
);

CREATE TABLE IF NOT EXISTS public.t_bienes_historial (
    id INTEGER NOT NULL PRIMARY KEY,
    id_bien INTEGER NOT NULL,
    tipo_movimiento VARCHAR(50) NOT NULL,
    ubicacion_anterior VARCHAR(150),
    ubicacion_nueva VARCHAR(150),
    responsable_anterior VARCHAR(150),
    responsable_nuevo VARCHAR(150),
    estado_anterior VARCHAR(50),
    estado_nuevo VARCHAR(50),
    observacion TEXT,
    usuario_accion VARCHAR(100),
    fecha_movimiento TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE SEQUENCE IF NOT EXISTS public.roles_id_seq OWNED BY public.roles.id;
ALTER TABLE public.roles
    ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass),
    ALTER COLUMN nombre TYPE VARCHAR(50);

CREATE SEQUENCE IF NOT EXISTS public.departamentos_id_seq OWNED BY public.departamentos.id;
ALTER TABLE public.departamentos
    ALTER COLUMN id SET DEFAULT nextval('public.departamentos_id_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.usuarios_id_seq OWNED BY public.usuarios.id;
ALTER TABLE public.usuarios
    ALTER COLUMN id SET DEFAULT nextval('public.usuarios_id_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.equipos_id_seq OWNED BY public.equipos.id;
ALTER TABLE public.equipos
    ALTER COLUMN id SET DEFAULT nextval('public.equipos_id_seq'::regclass);
ALTER TABLE public.equipos
    ADD COLUMN IF NOT EXISTS serial_bien VARCHAR(100);

ALTER TABLE public.reportes_fallas
    ADD COLUMN IF NOT EXISTS componente_id INTEGER;
ALTER TABLE public.reportes_fallas
    ADD COLUMN IF NOT EXISTS prioridad VARCHAR(10);

CREATE SEQUENCE IF NOT EXISTS public.componentes_id_seq OWNED BY public.componentes.id;
ALTER TABLE public.componentes
    ALTER COLUMN id SET DEFAULT nextval('public.componentes_id_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.dispositivos_red_id_seq
    OWNED BY public.dispositivos_red.id;
ALTER TABLE public.dispositivos_red
    ALTER COLUMN id SET DEFAULT nextval('public.dispositivos_red_id_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.historial_movimientos_id_seq
    OWNED BY public.historial_movimientos.id;
ALTER TABLE public.historial_movimientos
    ALTER COLUMN id SET DEFAULT nextval('public.historial_movimientos_id_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.reportes_fallas_id_seq OWNED BY public.reportes_fallas.id;
ALTER TABLE public.reportes_fallas
    ALTER COLUMN id SET DEFAULT nextval('public.reportes_fallas_id_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.password_resets_id_seq OWNED BY public.password_resets.id;
ALTER TABLE public.password_resets
    ALTER COLUMN id SET DEFAULT nextval('public.password_resets_id_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.t_bien_clasificacion_id_clas_seq
    OWNED BY public.t_bien_clasificacion.id_clas;
ALTER TABLE public.t_bien_clasificacion
    ALTER COLUMN id_clas SET DEFAULT
        nextval('public.t_bien_clasificacion_id_clas_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.t_bienes_tipos_esp_id_esp_seq
    OWNED BY public.t_bienes_tipos_esp.id_esp;
ALTER TABLE public.t_bienes_tipos_esp
    ALTER COLUMN id_esp SET DEFAULT nextval('public.t_bienes_tipos_esp_id_esp_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.t_bienes_tipos_detalle_id_detalle_seq
    OWNED BY public.t_bienes_tipos_detalle.id_detalle;
ALTER TABLE public.t_bienes_tipos_detalle
    ALTER COLUMN id_detalle SET DEFAULT
        nextval('public.t_bienes_tipos_detalle_id_detalle_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.t_bienes_id_seq OWNED BY public.t_bienes.id;
ALTER TABLE public.t_bienes
    ALTER COLUMN id SET DEFAULT nextval('public.t_bienes_id_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.t_bienes_asignaciones_id_asignacion_seq
    OWNED BY public.t_bienes_asignaciones.id_asignacion;
ALTER TABLE public.t_bienes_asignaciones
    ALTER COLUMN id_asignacion SET DEFAULT
        nextval('public.t_bienes_asignaciones_id_asignacion_seq'::regclass);

CREATE SEQUENCE IF NOT EXISTS public.t_bienes_historial_id_seq
    OWNED BY public.t_bienes_historial.id;
ALTER TABLE public.t_bienes_historial
    ALTER COLUMN id SET DEFAULT nextval('public.t_bienes_historial_id_seq'::regclass);

CREATE UNIQUE INDEX IF NOT EXISTS roles_nombre_key ON public.roles (nombre);
CREATE UNIQUE INDEX IF NOT EXISTS departamentos_nombre_key ON public.departamentos (nombre);
CREATE UNIQUE INDEX IF NOT EXISTS usuarios_cedula_key ON public.usuarios (cedula);
CREATE UNIQUE INDEX IF NOT EXISTS usuarios_correo_key ON public.usuarios (correo);
CREATE UNIQUE INDEX IF NOT EXISTS password_resets_token_hash_key
    ON public.password_resets (token_hash);
CREATE UNIQUE INDEX IF NOT EXISTS t_bienes_codigo_bien_key
    ON public.t_bienes (codigo_bien);
CREATE UNIQUE INDEX IF NOT EXISTS t_bienes_tipos_esp_codigo_key
    ON public.t_bienes_tipos_esp (id_clasificacion, no_tipo_espe);
CREATE UNIQUE INDEX IF NOT EXISTS t_bienes_tipos_detalle_codigo_key
    ON public.t_bienes_tipos_detalle (
        id_tipo_clas,
        id_tipo_especifico,
        no_tipo_detalle
    );

CREATE INDEX IF NOT EXISTS idx_asignaciones_bien
    ON public.t_bienes_asignaciones (id_bien);
CREATE INDEX IF NOT EXISTS idx_bienes_clasificacion
    ON public.t_bienes (id_clas, id_esp, id_detalle);
CREATE INDEX IF NOT EXISTS idx_bienes_codigo
    ON public.t_bienes (codigo_bien);
CREATE INDEX IF NOT EXISTS idx_bienes_responsable
    ON public.t_bienes (responsable_cedula);
CREATE INDEX IF NOT EXISTS idx_historial_bien
    ON public.t_bienes_historial (id_bien);
CREATE INDEX IF NOT EXISTS idx_password_resets_expires_at
    ON public.password_resets (expires_at);
CREATE INDEX IF NOT EXISTS idx_password_resets_usuario_id
    ON public.password_resets (usuario_id);

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'usuarios_rol_id_fkey'
          AND conrelid = 'public.usuarios'::regclass
    ) THEN
        ALTER TABLE public.usuarios
            ADD CONSTRAINT usuarios_rol_id_fkey
            FOREIGN KEY (rol_id) REFERENCES public.roles (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'usuarios_departamento_id_fkey'
          AND conrelid = 'public.usuarios'::regclass
    ) THEN
        ALTER TABLE public.usuarios
            ADD CONSTRAINT usuarios_departamento_id_fkey
            FOREIGN KEY (departamento_id)
            REFERENCES public.departamentos (id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'equipos_departamento_id_fkey'
          AND conrelid = 'public.equipos'::regclass
    ) THEN
        ALTER TABLE public.equipos
            ADD CONSTRAINT equipos_departamento_id_fkey
            FOREIGN KEY (departamento_id)
            REFERENCES public.departamentos (id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'equipos_empleado_asignado_id_fkey'
          AND conrelid = 'public.equipos'::regclass
    ) THEN
        ALTER TABLE public.equipos
            ADD CONSTRAINT equipos_empleado_asignado_id_fkey
            FOREIGN KEY (empleado_asignado_id)
            REFERENCES public.usuarios (id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'componentes_equipo_id_fkey'
          AND conrelid = 'public.componentes'::regclass
    ) THEN
        ALTER TABLE public.componentes
            ADD CONSTRAINT componentes_equipo_id_fkey
            FOREIGN KEY (equipo_id) REFERENCES public.equipos (id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'dispositivos_red_departamento_id_fkey'
          AND conrelid = 'public.dispositivos_red'::regclass
    ) THEN
        ALTER TABLE public.dispositivos_red
            ADD CONSTRAINT dispositivos_red_departamento_id_fkey
            FOREIGN KEY (departamento_id)
            REFERENCES public.departamentos (id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'historial_movimientos_equipo_id_fkey'
          AND conrelid = 'public.historial_movimientos'::regclass
    ) THEN
        ALTER TABLE public.historial_movimientos
            ADD CONSTRAINT historial_movimientos_equipo_id_fkey
            FOREIGN KEY (equipo_id) REFERENCES public.equipos (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'historial_movimientos_dispositivo_red_id_fkey'
          AND conrelid = 'public.historial_movimientos'::regclass
    ) THEN
        ALTER TABLE public.historial_movimientos
            ADD CONSTRAINT historial_movimientos_dispositivo_red_id_fkey
            FOREIGN KEY (dispositivo_red_id)
            REFERENCES public.dispositivos_red (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'historial_movimientos_usuario_accion_id_fkey'
          AND conrelid = 'public.historial_movimientos'::regclass
    ) THEN
        ALTER TABLE public.historial_movimientos
            ADD CONSTRAINT historial_movimientos_usuario_accion_id_fkey
            FOREIGN KEY (usuario_accion_id)
            REFERENCES public.usuarios (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'password_resets_usuario_id_fkey'
          AND conrelid = 'public.password_resets'::regclass
    ) THEN
        ALTER TABLE public.password_resets
            ADD CONSTRAINT password_resets_usuario_id_fkey
            FOREIGN KEY (usuario_id) REFERENCES public.usuarios (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'reportes_fallas_equipo_id_fkey'
          AND conrelid = 'public.reportes_fallas'::regclass
    ) THEN
        ALTER TABLE public.reportes_fallas
            ADD CONSTRAINT reportes_fallas_equipo_id_fkey
            FOREIGN KEY (equipo_id) REFERENCES public.equipos (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'reportes_fallas_dispositivo_red_id_fkey'
          AND conrelid = 'public.reportes_fallas'::regclass
    ) THEN
        ALTER TABLE public.reportes_fallas
            ADD CONSTRAINT reportes_fallas_dispositivo_red_id_fkey
            FOREIGN KEY (dispositivo_red_id)
            REFERENCES public.dispositivos_red (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'reportes_fallas_usuario_reporta_id_fkey'
          AND conrelid = 'public.reportes_fallas'::regclass
    ) THEN
        ALTER TABLE public.reportes_fallas
            ADD CONSTRAINT reportes_fallas_usuario_reporta_id_fkey
            FOREIGN KEY (usuario_reporta_id)
            REFERENCES public.usuarios (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'reportes_fallas_tecnico_asignado_id_fkey'
          AND conrelid = 'public.reportes_fallas'::regclass
    ) THEN
        ALTER TABLE public.reportes_fallas
            ADD CONSTRAINT reportes_fallas_tecnico_asignado_id_fkey
            FOREIGN KEY (tecnico_asignado_id)
            REFERENCES public.usuarios (id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'reportes_fallas_componente_id_fkey'
          AND conrelid = 'public.reportes_fallas'::regclass
    ) THEN
        ALTER TABLE public.reportes_fallas
            ADD CONSTRAINT reportes_fallas_componente_id_fkey
            FOREIGN KEY (componente_id)
            REFERENCES public.componentes (id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 't_bienes_tipos_esp_id_clasificacion_fkey'
          AND conrelid = 'public.t_bienes_tipos_esp'::regclass
    ) THEN
        ALTER TABLE public.t_bienes_tipos_esp
            ADD CONSTRAINT t_bienes_tipos_esp_id_clasificacion_fkey
            FOREIGN KEY (id_clasificacion)
            REFERENCES public.t_bien_clasificacion (id_clas) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 't_bienes_tipos_detalle_id_tipo_clas_fkey'
          AND conrelid = 'public.t_bienes_tipos_detalle'::regclass
    ) THEN
        ALTER TABLE public.t_bienes_tipos_detalle
            ADD CONSTRAINT t_bienes_tipos_detalle_id_tipo_clas_fkey
            FOREIGN KEY (id_tipo_clas)
            REFERENCES public.t_bien_clasificacion (id_clas) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 't_bienes_tipos_detalle_id_tipo_especifico_fkey'
          AND conrelid = 'public.t_bienes_tipos_detalle'::regclass
    ) THEN
        ALTER TABLE public.t_bienes_tipos_detalle
            ADD CONSTRAINT t_bienes_tipos_detalle_id_tipo_especifico_fkey
            FOREIGN KEY (id_tipo_especifico)
            REFERENCES public.t_bienes_tipos_esp (id_esp) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 't_bienes_id_clas_fkey'
          AND conrelid = 'public.t_bienes'::regclass
    ) THEN
        ALTER TABLE public.t_bienes
            ADD CONSTRAINT t_bienes_id_clas_fkey
            FOREIGN KEY (id_clas) REFERENCES public.t_bien_clasificacion (id_clas);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 't_bienes_id_esp_fkey'
          AND conrelid = 'public.t_bienes'::regclass
    ) THEN
        ALTER TABLE public.t_bienes
            ADD CONSTRAINT t_bienes_id_esp_fkey
            FOREIGN KEY (id_esp) REFERENCES public.t_bienes_tipos_esp (id_esp);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 't_bienes_id_detalle_fkey'
          AND conrelid = 'public.t_bienes'::regclass
    ) THEN
        ALTER TABLE public.t_bienes
            ADD CONSTRAINT t_bienes_id_detalle_fkey
            FOREIGN KEY (id_detalle) REFERENCES public.t_bienes_tipos_detalle (id_detalle);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 't_bienes_asignaciones_id_bien_fkey'
          AND conrelid = 'public.t_bienes_asignaciones'::regclass
    ) THEN
        ALTER TABLE public.t_bienes_asignaciones
            ADD CONSTRAINT t_bienes_asignaciones_id_bien_fkey
            FOREIGN KEY (id_bien) REFERENCES public.t_bienes (id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 't_bienes_historial_id_bien_fkey'
          AND conrelid = 'public.t_bienes_historial'::regclass
    ) THEN
        ALTER TABLE public.t_bienes_historial
            ADD CONSTRAINT t_bienes_historial_id_bien_fkey
            FOREIGN KEY (id_bien) REFERENCES public.t_bienes (id) ON DELETE CASCADE;
    END IF;
END
$$;

DO $$
DECLARE
    item RECORD;
    sequence_name TEXT;
    maximum_id BIGINT;
BEGIN
    FOR item IN
        SELECT *
        FROM (
            VALUES
                ('roles', 'id'),
                ('departamentos', 'id'),
                ('usuarios', 'id'),
                ('equipos', 'id'),
                ('componentes', 'id'),
                ('dispositivos_red', 'id'),
                ('historial_movimientos', 'id'),
                ('reportes_fallas', 'id'),
                ('password_resets', 'id'),
                ('t_bien_clasificacion', 'id_clas'),
                ('t_bienes_tipos_esp', 'id_esp'),
                ('t_bienes_tipos_detalle', 'id_detalle'),
                ('t_bienes', 'id'),
                ('t_bienes_asignaciones', 'id_asignacion'),
                ('t_bienes_historial', 'id')
        ) AS ids(table_name, column_name)
    LOOP
        sequence_name := pg_get_serial_sequence(
            format('%I.%I', 'public', item.table_name),
            item.column_name
        );

        EXECUTE format(
            'SELECT MAX(%I) FROM public.%I',
            item.column_name,
            item.table_name
        )
        INTO maximum_id;

        IF sequence_name IS NOT NULL THEN
            PERFORM setval(
                sequence_name::REGCLASS,
                COALESCE(maximum_id, 1),
                maximum_id IS NOT NULL
            );
        END IF;
    END LOOP;
END
$$;
