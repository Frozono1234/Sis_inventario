DO $$
DECLARE
    table_name TEXT;
    sequence_name TEXT;
    max_id BIGINT;
BEGIN
    FOREACH table_name IN ARRAY ARRAY[
        'roles',
        'departamentos',
        'usuarios',
        'equipos',
        'dispositivos_red',
        'componentes',
        'historial_movimientos',
        'reportes_fallas'
    ]
    LOOP
        sequence_name := pg_get_serial_sequence(
            format('%I.%I', 'public', table_name),
            'id'
        );

        IF sequence_name IS NOT NULL THEN
            EXECUTE format(
                'SELECT COALESCE(MAX(id), 0) FROM %I.%I',
                'public',
                table_name
            )
            INTO max_id;

            PERFORM setval(
                sequence_name::REGCLASS,
                GREATEST(max_id, 1),
                max_id > 0
            );
        END IF;
    END LOOP;
END
$$;
