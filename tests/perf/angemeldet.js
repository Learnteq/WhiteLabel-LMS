// Lasttest der angemeldeten Abläufe gegen Staging, läuft nur in der Stufe full.
// BASE_URL kommt aus STAGING_URL, LOGIN_USER und LOGIN_PASSWORD gehören zu einem Testkonto ohne Administrationsrechte.
// Ohne Testkonto wird nichts geprüft.
import http from 'k6/http';
import { check, fail, sleep } from 'k6';

const BASE = __ENV.BASE_URL;
const USER = __ENV.LOGIN_USER;
const PASSWORD = __ENV.LOGIN_PASSWORD;

export const options = USER && PASSWORD ? {
  vus: 10,
  duration: '2m',
  noCookiesReset: true,
  thresholds: {
    checks: ['rate>0.99'],
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<800'],
  },
} : { vus: 1, iterations: 1 };

let loggedIn = false;

function login() {
  const form = http.get(`${BASE}/login/index.php`);
  const token = form.html().find('input[name="logintoken"]').attr('value');
  const res = http.post(`${BASE}/login/index.php`, { username: USER, password: PASSWORD, logintoken: token });
  if (!check(res, { 'angemeldet': (r) => r.body.includes('/login/logout.php') })) {
    sleep(5);
    fail('Anmeldung fehlgeschlagen');
  }
  loggedIn = true;
}

export default function () {
  if (!USER || !PASSWORD) {
    console.log('Kein Testkonto, angemeldete Abläufe nicht geprüft.');
    return;
  }
  if (!loggedIn) {
    login();
  }
  for (const path of ['/my/', '/my/courses.php']) {
    const res = http.get(`${BASE}${path}`);
    check(res, { 'Seite angemeldet': (r) => r.status === 200 && r.body.includes('/login/logout.php') });
    sleep(1);
  }
}
