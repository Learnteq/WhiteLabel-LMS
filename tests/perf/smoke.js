// Lasttest gegen Staging, läuft nur in der Stufe full. BASE_URL kommt aus der Variable STAGING_URL.
import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  vus: 10,
  duration: '2m',
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<800'],
  },
};

const BASE = __ENV.BASE_URL;

export default function () {
  const res = http.get(`${BASE}/`);
  check(res, { 'Status 200': (r) => r.status === 200 });
  sleep(1);
}
