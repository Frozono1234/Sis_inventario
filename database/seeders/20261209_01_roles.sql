INSERT INTO public.roles (id, nombre)
VALUES
    (1, 'Administrador'),
    (2, 'Soporte_tecnico'),
    (3, 'Empleado'),
    (4, 'Bienes_nacionales')
ON CONFLICT (id) DO UPDATE
SET nombre = EXCLUDED.nombre;

SELECT setval(
    'public.roles_id_seq',
    COALESCE((SELECT MAX(id) FROM public.roles), 1),
    EXISTS (SELECT 1 FROM public.roles)
);
