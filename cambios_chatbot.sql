-- ConArte · Chatbot — ejecutar una sola vez en phpMyAdmin (base conarte_db)
USE conarte_db;

-- Registro de preguntas que el bot no supo responder (sirve para mejorar las FAQ)
CREATE TABLE IF NOT EXISTS chatbot_consultas (
  id_consulta INT AUTO_INCREMENT PRIMARY KEY,
  pregunta    VARCHAR(255) NOT NULL,
  creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_consultas_fecha (creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Mejora de palabras clave de las 3 preguntas originales
UPDATE chatbot_faq SET palabras_clave = 'proyectos,servicios,que hacen,que construyen,que hace,tipo de obra,obras'
  WHERE pregunta = '¿Qué tipo de proyectos realiza ConArte?';
UPDATE chatbot_faq SET palabras_clave = 'cotizacion,cotizar,precio,presupuesto,cuanto cuesta,costo'
  WHERE pregunta = '¿Cómo puedo solicitar una cotización?';
UPDATE chatbot_faq SET palabras_clave = 'ciudades,ubicacion,donde trabajan,zona,cobertura,municipios,estado'
  WHERE pregunta = '¿En qué ciudades trabajan?';

-- Preguntas frecuentes adicionales (basadas en los datos oficiales de contacto)
INSERT INTO chatbot_faq (pregunta, respuesta, palabras_clave) VALUES
 ('¿Dónde están ubicadas sus oficinas?',
  'Nuestras oficinas están en Calzada Pedro Galván No. 68, Col. Centro, Colima, Col. C.P. 28000.',
  'oficina,oficinas,direccion,domicilio,donde estan,donde se ubican,como llegar'),
 ('¿Cuál es su teléfono?',
  'Puedes llamarnos al +52 312 330 4976.',
  'telefono,llamar,llamada,numero,celular,marcar'),
 ('¿Tienen WhatsApp?',
  'Sí, escríbenos por WhatsApp al +52 313 329 0462 o usa el botón verde en la esquina de esta página.',
  'whatsapp,wasap,whats,mensaje directo,chat'),
 ('¿Cuál es su correo electrónico?',
  'Nuestro correo es contacto@conarte.net.',
  'correo,email,e-mail,mail,electronico'),
 ('¿Dónde puedo ver sus proyectos realizados?',
  'En la sección Portafolio encontrarás nuestros proyectos clasificados por género arquitectónico, con fotografías y fecha de ejecución.',
  'portafolio,galeria,fotos,ver proyectos,trabajos realizados,obras realizadas,ejemplos'),
 ('¿Tienen obras en proceso?',
  'Sí. En el Portafolio, dentro de la categoría «Obras en proceso», puedes ver los proyectos que estamos construyendo actualmente.',
  'obras en proceso,en construccion,obra actual,avance,construyendo ahora'),
 ('¿Cuánto tiempo tiene ConArte en el mercado?',
  'ConArte Construcciones cuenta con proyectos ejecutados desde 2010. En la sección Trayectoria puedes conocer nuestra historia, misión, visión y valores.',
  'experiencia,trayectoria,historia,años,desde cuando,antiguedad,quienes son,quienes somos'),
 ('¿Construyen casas?',
  'Sí, desarrollamos proyectos residenciales. Para platicar tu proyecto, escríbenos desde la sección Contacto o por WhatsApp.',
  'casa,casas,vivienda,residencial,residencia,fraccionamiento,departamento'),
 ('¿Trabajan con gobierno o escuelas?',
  'Sí, hemos ejecutado obra pública, proyectos educativos e institucionales. Puedes verlos en el Portafolio, en las categorías Gobierno y Obra Pública, Educativo e Institucional.',
  'gobierno,obra publica,escuela,escuelas,educativo,bachillerato,universidad,licitacion,institucional');
