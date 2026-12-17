export const environment = {
  production: true,
  // En producción apunta a la API desplegada (mismo dominio/subcarpeta).
  apiUrl: 'https://txemaserrano.com/angular/cuaderno-backend/index.php',
  // ID de cliente OAuth ("Aplicación web") de Google Cloud para el acceso con Google.
  // No es un secreto. Debe coincidir con 'google_client_id' de backend-php/config.php.
  googleClientId: '272491114574-61u7qjduukp7ed9eqk10e6u9log4sg0s.apps.googleusercontent.com',
  appConfig: {
    comunidad: 'Euskadi',
    sistemaEducativo: 'Formación Profesional',
    evaluaciones: ['1ª Evaluación', '2ª Evaluación', '3ª Evaluación', 'Ordinaria', 'Extraordinaria'],
    cursoAcademico: '2025-2026',
    notaMinAprobado: 5,
    notaMaxima: 10,
    porcentajeAsistenciaMinimo: 85
  }
};