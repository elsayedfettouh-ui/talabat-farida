// Concurrent users, not requests per second. A stage climbs, holds, then comes down.
export const REQUIRED = [100, 500, 1000, 2000, 3000, 4000, 10000, 20000];
export const LADDER = [5, 10, 25, 50, 75, 100, 200, 300, 400, 500, 750, 1000, 1500, 2000, 2500, 3000, 3500, 4000, 6000, 8000, 10000, 15000, 20000];

const seconds = (value, fallback) => (value ? Number(value) : fallback);

export function profile(users) {
    if (!LADDER.includes(users)) throw new Error(`USERS must be one of: ${LADDER.join(', ')}`);
    // At most 20 new users a second, never faster than 30 seconds.
    const climb = seconds(__ENV.CLIMB, Math.max(30, Math.ceil(users / 20)));
    const hold = seconds(__ENV.HOLD, users <= 5 ? 60 : 300);

    return {
        climb,
        hold,
        stages: [
            { duration: `${climb}s`, target: users },
            { duration: `${hold}s`, target: users },
            { duration: '30s', target: 0 },
        ],
    };
}
