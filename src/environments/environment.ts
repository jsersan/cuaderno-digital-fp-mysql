export const environment = {
  production: false,
  // URL base de la API REST (backend PHP en MAMP). Apache de MAMP suele ser 8888.
  // Ajusta la ruta a donde copies la carpeta backend-php dentro de htdocs.
  apiUrl: 'http://localhost:8888/angular20/13-cuaderno-digital-fp-mysql/backend-php/index.php',
  // ID de cliente OAuth ("Aplicación web") de Google Cloud para el acceso con Google.
  // No es un secreto. Debe coincidir con 'google_client_id' de backend-php/config.php.
  googleClientId: '272491114574-61u7qjduukp7ed9eqk10e6u9log4sg0s.apps.googleusercontent.com',
  appConfig: {
    comunidad: 'Euskadi',
    sistemaEducativo: 'Formación Profesional',
    evaluaciones: ['1ª Evaluación', '2ª Evaluación', '1ª Evaluación Final', '2ª Evaluación Final'],
    cursoAcademico: '2025-2026',
    notaMinAprobado: 5,
    notaMaxima: 10,
    porcentajeAsistenciaMinimo: 85
  }
};