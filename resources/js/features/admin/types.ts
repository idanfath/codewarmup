/** Laravel's length-aware paginator as Inertia receives it. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type GenerationCounts = {
    started: number;
    succeeded: number;
    failed: number;
    declined: number;
    averageSeconds: number | null;
};

export type AttemptCounts = {
    started: number;
    finished: number;
    passed: number;
};

export type DailyCost = { date: string; cost: number; calls: number };

export type AdminOverview = {
    users: {
        total: number;
        newThisWeek: number;
        activeToday: number;
        activeThisWeek: number;
        testers: number;
        banned: number;
    };
    generations: { today: GenerationCounts; week: GenerationCounts };
    attempts: { today: AttemptCounts; week: AttemptCounts };
    reviewQuestions: { today: number; week: number };
    cost: { today: number; month: number; daily: DailyCost[] };
};

export type SystemSummary = {
    piston: { ok: boolean; latencyMs: number | null; runtimes: string[] };
    queue: {
        pending: number;
        byQueue: Record<string, number>;
        oldestSeconds: number | null;
        failed: number;
    };
    scheduler: { ok: boolean; lastRun: string | null };
};

export type FailedJob = {
    uuid: string;
    job: string;
    queue: string;
    error: string;
    failedAt: string;
};

export type SystemDetails = SystemSummary & {
    failedJobs: FailedJob[];
    services: { name: string; ok: boolean; detail: string }[];
    storage: { materials: number; materialBytes: number };
};

export type AiUsage = {
    days: number;
    totals: {
        calls: number;
        inputTokens: number;
        cachedTokens: number;
        outputTokens: number;
        thinkingTokens: number;
        webSearches: number;
        audioSeconds: number;
        pages: number;
        cost: number;
        testerCost: number;
    };
    byFeature: {
        feature: string;
        label: string;
        calls: number;
        inputTokens: number;
        outputTokens: number;
        cost: number;
    }[];
    byModel: {
        model: string;
        calls: number;
        inputTokens: number;
        cachedTokens: number;
        outputTokens: number;
        cost: number;
    }[];
    daily: DailyCost[];
    topUsers: {
        id: number;
        name: string | null;
        email: string | null;
        tester: boolean;
        calls: number;
        cost: number;
    }[];
};

export type AdminUser = {
    id: number;
    name: string;
    email: string;
    avatarUrl: string | null;
    role: 'user' | 'admin';
    verified: boolean;
    banned: boolean;
    tester: boolean;
    testerUntil: string | null;
    joinedAt: string;
};

export type AdminUserRow = AdminUser & {
    problems: number;
    attempts: number;
    warnings: number;
    cost30d: number;
};

export type UserFilter = 'all' | 'tester' | 'banned' | 'unverified' | 'admin';

export type AdminUserStats = {
    problems: number;
    attempts: number;
    passed: number;
    averageScore: number | null;
    generations: number;
    generationsFailed: number;
    reviewQuestions: number;
    warnings: number;
    closedChats: number;
    costTotal: number;
    cost30d: number;
    byFeature: { label: string; calls: number; tokens: number; cost: number }[];
    lastActive: string | null;
};

export type SentNotification = {
    id: number;
    title: string;
    body: string | null;
    target: string;
    actionUrl: string | null;
    actionLabel: string | null;
    sender: string | null;
    recipients: number;
    read: number;
    sentAt: string;
};

export type ModerationMessage = {
    id: number;
    role: 'user' | 'assistant';
    content: string;
    at: string | null;
};

export type ModerationCase = {
    id: number;
    type: 'warning' | 'closed';
    reason: string;
    messages: ModerationMessage[];
    reviewedAt: string | null;
    createdAt: string;
    user: { id: number; name: string; email: string; banned: boolean } | null;
    problemTitle: string | null;
    attemptNumber: number | null;
    chatClosed: boolean;
    chatWarnings: number;
};
