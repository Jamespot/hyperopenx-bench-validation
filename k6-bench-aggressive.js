import http from 'k6/http';
import { check, sleep } from 'k6';
import { Rate, Trend } from 'k6/metrics';

const errorRate = new Rate('errors');
const readDuration = new Trend('read_duration');
const writeDuration = new Trend('write_duration');
const mixedDuration = new Trend('mixed_duration');

const BASE_URL = __ENV.BASE_URL || 'http://51.158.62.64:8090';

export const options = {
    scenarios: {
        load_test: {
            executor: 'ramping-vus',
            startVUs: 1,
            stages: [
                { duration: '1m',  target: 30 },
                { duration: '2m',  target: 30 },
                { duration: '1m',  target: 60 },
                { duration: '2m',  target: 60 },
                { duration: '1m',  target: 100 },
                { duration: '2m',  target: 100 },
                { duration: '1m',  target: 0 },
            ],
        },
    },
    thresholds: {
        http_req_duration: ['p(95)<5000'],
        errors: ['rate<0.2'],
    },
};

export function setup() {
    const res = http.get(`${BASE_URL}/bench.php?action=init`);
    check(res, { 'init ok': (r) => r.status === 200 });

    for (let i = 0; i < 200; i++) {
        http.get(`${BASE_URL}/bench.php?action=write`);
    }
}

export default function () {
    const rand = Math.random();

    if (rand < 0.5) {
        const res = http.get(`${BASE_URL}/bench.php?action=read`);
        readDuration.add(res.timings.duration);
        check(res, { 'read ok': (r) => r.status === 200 });
        errorRate.add(res.status !== 200);
    } else if (rand < 0.8) {
        const res = http.get(`${BASE_URL}/bench.php?action=write`);
        writeDuration.add(res.timings.duration);
        check(res, { 'write ok': (r) => r.status === 200 });
        errorRate.add(res.status !== 200);
    } else {
        const res = http.get(`${BASE_URL}/bench.php?action=mixed`);
        mixedDuration.add(res.timings.duration);
        check(res, { 'mixed ok': (r) => r.status === 200 });
        errorRate.add(res.status !== 200);
    }

    sleep(0.05);
}
