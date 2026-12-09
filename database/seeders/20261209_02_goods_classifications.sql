INSERT INTO public.t_bien_clasificacion (id_clas, nombre, descripcion)
VALUES
    (
        1,
        'Bienes Inmuebles',
        'Bienes arraigados al suelo, edificaciones y terrenos institucionales.'
    ),
    (
        2,
        'Bienes Muebles',
        'Bienes que pueden trasladarse de un lugar a otro conservando su integridad.'
    ),
    (
        3,
        'Bienes Semovientes',
        'Animales de cría, carga o producción.'
    )
ON CONFLICT (id_clas) DO UPDATE
SET nombre = EXCLUDED.nombre,
    descripcion = EXCLUDED.descripcion;

SELECT setval(
    'public.t_bien_clasificacion_id_clas_seq',
    GREATEST(
        COALESCE(MAX(id_clas), 1),
        (SELECT last_value FROM public.t_bien_clasificacion_id_clas_seq)
    ),
    EXISTS (SELECT 1 FROM public.t_bien_clasificacion)
)
FROM public.t_bien_clasificacion;
