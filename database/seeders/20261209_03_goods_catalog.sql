WITH tipos (id_clasificacion, no_tipo_espe, nombre, descripcion) AS (
    VALUES
        (
            1,
            1,
            'Edificaciones y Construcciones',
            'Edificios, instalaciones y obras de infraestructura institucionales.'
        ),
        (
            1,
            2,
            'Tierras y Terrenos',
            'Terrenos urbanos, rurales, parcelas y lotes institucionales.'
        ),
        (
            2,
            1,
            'Maquinarias, Muebles y Demas Equipos de oficina',
            'Equipos y mobiliario general de oficinas administrativas.'
        ),
        (
            2,
            2,
            'Mobiliario y Enceres de Alojamiento',
            'Muebles destinados para dormitorios, residencias o alojamiento.'
        ),
        (
            2,
            3,
            'Maquinaria y Demas Equipos de Construccion, Campo, Industria y Taller',
            'Maquinaria pesada y herramientas de taller o campo.'
        ),
        (
            2,
            4,
            'Equipos de Transporte',
            'Vehiculos automotores y medios de transporte.'
        ),
        (
            2,
            5,
            'Equipos de Telecomunicacion',
            'Sistemas de radio, telefonia y transmision de datos.'
        ),
        (
            2,
            6,
            'Equipos Medicos',
            'Aparatos e instrumentos medicos quirurgicos.'
        ),
        (
            2,
            7,
            'Equipos Medicos y Enseñanza',
            'Equipos didacticos, de laboratorio y enseñanza.'
        ),
        (
            2,
            8,
            'Colecciones Culturales, Artisticas e Historicas',
            'Obras de arte, piezas museisticas y colecciones historicas.'
        ),
        (
            2,
            9,
            'Armamentos y Equipos de Defensa',
            'Equipamiento de seguridad y defensa.'
        ),
        (
            2,
            10,
            'Instalaciones Provisionales',
            'Bienes e instalaciones temporales o modulares.'
        ),
        (
            2,
            11,
            'Otros Elementos devolutivos',
            'Bienes devolutivos diversos no clasificados en otra categoria.'
        ),
        (
            3,
            12,
            'Semovientes',
            'Animales de cria, carga o produccion.'
        ),
        (
            2,
            13,
            'Equipos de Procesamientos de Datos',
            'Computadoras, servidores, impresoras y perifericos de TI.'
        )
)
UPDATE t_bienes_tipos_esp AS tipo
SET nombre = tipos.nombre,
    descripcion = tipos.descripcion
FROM tipos
WHERE tipo.id_clasificacion = tipos.id_clasificacion
  AND tipo.no_tipo_espe = tipos.no_tipo_espe;

WITH tipos (id_clasificacion, no_tipo_espe, nombre, descripcion) AS (
    VALUES
        (
            1,
            1,
            'Edificaciones y Construcciones',
            'Edificios, instalaciones y obras de infraestructura institucionales.'
        ),
        (
            1,
            2,
            'Tierras y Terrenos',
            'Terrenos urbanos, rurales, parcelas y lotes institucionales.'
        ),
        (
            2,
            1,
            'Maquinarias, Muebles y Demas Equipos de oficina',
            'Equipos y mobiliario general de oficinas administrativas.'
        ),
        (
            2,
            2,
            'Mobiliario y Enceres de Alojamiento',
            'Muebles destinados para dormitorios, residencias o alojamiento.'
        ),
        (
            2,
            3,
            'Maquinaria y Demas Equipos de Construccion, Campo, Industria y Taller',
            'Maquinaria pesada y herramientas de taller o campo.'
        ),
        (
            2,
            4,
            'Equipos de Transporte',
            'Vehiculos automotores y medios de transporte.'
        ),
        (
            2,
            5,
            'Equipos de Telecomunicacion',
            'Sistemas de radio, telefonia y transmision de datos.'
        ),
        (
            2,
            6,
            'Equipos Medicos',
            'Aparatos e instrumentos medicos quirurgicos.'
        ),
        (
            2,
            7,
            'Equipos Medicos y Enseñanza',
            'Equipos didacticos, de laboratorio y enseñanza.'
        ),
        (
            2,
            8,
            'Colecciones Culturales, Artisticas e Historicas',
            'Obras de arte, piezas museisticas y colecciones historicas.'
        ),
        (
            2,
            9,
            'Armamentos y Equipos de Defensa',
            'Equipamiento de seguridad y defensa.'
        ),
        (
            2,
            10,
            'Instalaciones Provisionales',
            'Bienes e instalaciones temporales o modulares.'
        ),
        (
            2,
            11,
            'Otros Elementos devolutivos',
            'Bienes devolutivos diversos no clasificados en otra categoria.'
        ),
        (
            3,
            12,
            'Semovientes',
            'Animales de cria, carga o produccion.'
        ),
        (
            2,
            13,
            'Equipos de Procesamientos de Datos',
            'Computadoras, servidores, impresoras y perifericos de TI.'
        )
)
INSERT INTO t_bienes_tipos_esp (id_clasificacion, no_tipo_espe, nombre, descripcion)
SELECT tipos.id_clasificacion,
       tipos.no_tipo_espe,
       tipos.nombre,
       tipos.descripcion
FROM tipos
WHERE NOT EXISTS (
    SELECT 1
    FROM t_bienes_tipos_esp AS existente
    WHERE existente.id_clasificacion = tipos.id_clasificacion
      AND existente.no_tipo_espe = tipos.no_tipo_espe
);

WITH detalles (id_clas, no_tipo_espe, no_tipo_detalle, nombre, descripcion) AS (
    VALUES
        (1, 1, 1, 'Edificios para Oficinas y Administración', 'Edificios para oficinas y administración institucional.'),
        (1, 1, 2, 'Edificios para Educación, Aulas y Laboratorios', 'Edificios educativos, aulas y laboratorios.'),
        (1, 1, 3, 'Edificios Médico-Asistenciales (Enfermería / Clínicas)', 'Enfermerías, clínicas y edificaciones de atención médica.'),
        (1, 1, 4, 'Galpones, Depósitos y Almacenes', 'Galpones, depósitos y almacenes institucionales.'),
        (1, 1, 5, 'Auditorios, Teatros y Salas de Conferencias', 'Auditorios, teatros y salas de conferencias.'),
        (1, 1, 6, 'Instalaciones Deportivas y Recreacionales', 'Instalaciones deportivas y recreacionales.'),
        (1, 1, 7, 'Viviendas y Residencias Universitarias', 'Viviendas y residencias universitarias.'),
        (1, 1, 8, 'Obras de Infraestructura', 'Vialidad interna, cercas perimetrales y tanques.'),
        (1, 2, 1, 'Terrenos Urbanos', 'Terrenos ubicados en zonas urbanas.'),
        (1, 2, 2, 'Terrenos Rurales / Agrícolas', 'Fincas, hatos, haciendas y fundos.'),
        (1, 2, 3, 'Parcelas y Lotes Institucionales', 'Parcelas y lotes pertenecientes a la institución.'),
        (2, 1, 1, 'Mobiliario de Oficina', 'Escritorios, sillas giratorias/fijas, mesas, archivadores, estantes, bibliotecas, gabinetes, cajas fuertes.'),
        (2, 1, 2, 'Máquinas y Equipos de Oficina', 'Fotocopiadoras, escáneres, calculadoras, destructoras de papel, encuadernadoras, guillotinas.'),
        (2, 1, 3, 'Equipos de Climatización y Ambiente', 'Aires acondicionados split/ventana, enfriadores de agua, circuladores de aire, aspiradoras.'),
        (2, 1, 4, 'Símbolos Patrios y Decoración Institucional', 'Banderas nacionales, escudos, carteleras y cuadros.'),
        (2, 2, 1, 'Mobiliario de Dormitorio y Residencia', 'Camas, literas, colchones, escaparates y mesas de noche.'),
        (2, 2, 2, 'Equipos de Cocina, Comedor y Refrigeración', 'Neveras, congeladores, cocinas industriales, hornos, cafeteras y campanas extractoras.'),
        (2, 2, 3, 'Equipos de Lavandería y Limpieza', 'Lavadoras, secadoras y pulidoras industriales.'),
        (2, 3, 1, 'Equipos de Taller y Herramientas de Uso General', 'Bancos de taller, cajas de herramientas, taladros, esmeriles, compresores de aire, gatos hidráulicos y soldadoras.'),
        (2, 3, 2, 'Maquinarias y Equipo de Construcción y Conservación', 'Mezcladoras, bombas mecánicas, plantas eléctricas/generadores, carretillas, andamios y escaleras industriales.'),
        (2, 3, 3, 'Maquinaria y Equipo para Mantenimiento de Automotores', 'Alineadores, balanceadoras, elevadores de vehículos, cargadores de baterías y probadores de inyectores.'),
        (2, 3, 4, 'Maquinaria Agrícola, Jardinería y Campo', 'Podadoras, desmalezadoras, motosierras, tractores y sistemas de riego.'),
        (2, 3, 5, 'Equipos de Carpintería y Herrería', 'Sierras eléctricas, cepilladoras, tornos y dobladoras de láminas.'),
        (2, 4, 1, 'Vehículos Automotores Terrestres de Pasajeros', 'Automóviles sedán, camionetas de pasajeros, autobuses, minibuses y rústicos.'),
        (2, 4, 2, 'Vehículos de Carga y Trabajo', 'Camionetas pick-up, camiones de estacas, camiones volteo, furgones, cisternas y grúas.'),
        (2, 4, 3, 'Vehículos de Emergencia y Seguridad', 'Ambulancias, camiones de bomberos y radiopatrullas.'),
        (2, 4, 4, 'Vehículos de Dos Ruedas y Tracción Menor', 'Motocicletas, motonetas, bicicletas y carritos eléctricos.'),
        (2, 4, 5, 'Equipos de Elevación y Carga Interna', 'Montacargas y transpaletas hidráulicas.'),
        (2, 5, 1, 'Equipos de Telefonía y Comunicación Interna', 'Centrales telefónicas, teléfonos IP/analógicos e intercomunicadores.'),
        (2, 5, 2, 'Equipos de Radiocomunicación', 'Radios transmisores portátiles, radios base, repetidoras y antenas.'),
        (2, 5, 3, 'Equipos de Conectividad y Redes', 'Switches, routers, racks de telecomunicaciones, concentradores y firewalls físicos.'),
        (2, 5, 4, 'Equipos de Audio, Sonido y Señalamiento', 'Amplificadores, consolas de sonido, micrófonos, cornetas ambientales y alarmas.'),
        (2, 6, 1, 'Mobiliario Clínico y Hospitalario', 'Camillas de examinación, camas clínicas, vitrinas médicas, biombos y carros de cura.'),
        (2, 6, 2, 'Equipos de Diagnóstico y Monitoreo', 'Tensiómetros, estetoscopios, electrocardiógrafos, oxímetros, balanzas clínicas y otoscopios.'),
        (2, 6, 3, 'Equipos Odontológicos', 'Unidades odontológicas completas, compresores dentales, lámparas de fotocurado y autoclaves.'),
        (2, 6, 4, 'Equipos de Primeros Auxilios y Emergencia', 'Desfibriladores, nebulizadores, bombonas de oxígeno y botiquines estructurados.'),
        (2, 7, 1, 'Mobiliario Académico y de Aulas', 'Pupitres, mesas-sillas universitarias, pizarras acrílicas/interactivas y cátedras/podios.'),
        (2, 7, 2, 'Equipos Audiovisuales y Didácticos', 'Video beams/proyectores multimedia, pantallas de proyección y televisores educativos.'),
        (2, 7, 3, 'Equipos Científicos y de Laboratorio', 'Microscopios, centrífugas, balanzas analíticas, agitadores, destiladores, estufas de cultivo y campanas de gases.'),
        (2, 7, 4, 'Instrumentos Musicales y Equipos Deportivos', 'Pianos, guitarras, equipos de sonido de banda, arcos, tableros y máquinas de gimnasio.'),
        (2, 8, 1, 'Obras de Arte', 'Pinturas, esculturas, murales y grabados.'),
        (2, 8, 2, 'Piezas Históricas y Museísticas', 'Documentos históricos, reliquias y bustos conmemorativos.'),
        (2, 8, 3, 'Colecciones Bibliográficas Especiales', 'Libros antiguos y archivos históricos patrimoniales.'),
        (2, 9, 1, 'Armamento Institucional', 'Armas de fuego asignadas a cuerpos de seguridad interna.'),
        (2, 9, 2, 'Equipos de Protección y Seguridad Física', 'Chalecos antibalas, detectores de metales, escudos y esposas.'),
        (2, 10, 1, 'Estructuras Desmontables', 'Casetas de vigilancia modulares, contenedores acondicionados, carpas institucionales y stands.'),
        (2, 11, 1, 'Bienes Diversos No Clasificados', 'Equipos de cocina menor, relojes de control de asistencia y extintores de incendio.'),
        (3, 12, 1, 'Ganado Bovino', 'Toros, vacas y novillos.'),
        (3, 12, 2, 'Ganado Equino', 'Caballos, yeguas y mulas.'),
        (3, 12, 3, 'Ganado Porcino, Ovino y Caprino', 'Cerdos, ovejas y cabras.'),
        (3, 12, 4, 'Aves y Especies Menores de Investigación', 'Aves de corral, conejos y peces de acuicultura.'),
        (2, 13, 1, 'Computadoras de Escritorio', 'CPU, Desktop, All-in-One y Workstations.'),
        (2, 13, 2, 'Computadoras Portátiles y Móviles', 'Laptops, Notebooks y Tablets institucionales.'),
        (2, 13, 3, 'Servidores y Almacenamiento', 'Servidores rack/torre, unidades NAS/SAN y librerías de respaldo.'),
        (2, 13, 4, 'Periféricos de Salida y Digitalización', 'Monitores, impresoras láser/tinta, plotters, escáneres de documentos y lectores de código de barras.'),
        (2, 13, 5, 'Protección Eléctrica y Respaldo TI', 'UPS, reguladores de voltaje y supresores de picos industriales.')
)
INSERT INTO t_bienes_tipos_detalle (
    id_tipo_clas,
    id_tipo_especifico,
    no_tipo_detalle,
    nombre,
    descripcion
)
SELECT detalles.id_clas,
       tipo.id_esp,
       detalles.no_tipo_detalle,
       detalles.nombre,
       detalles.descripcion
FROM detalles
INNER JOIN t_bienes_tipos_esp AS tipo
    ON tipo.id_clasificacion = detalles.id_clas
   AND tipo.no_tipo_espe = detalles.no_tipo_espe
WHERE NOT EXISTS (
    SELECT 1
    FROM t_bienes_tipos_detalle AS existente
    WHERE existente.id_tipo_clas = detalles.id_clas
      AND existente.id_tipo_especifico = tipo.id_esp
      AND existente.no_tipo_detalle = detalles.no_tipo_detalle
);

