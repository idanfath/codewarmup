import { legalContactEmail } from '@/features/legal/config';

/**
 * Project links in the footer. Leave a href empty until the thing exists;
 * empty links render as "segera" instead of a dead link.
 */
export const projectLinks = {
    github: 'https://github.com/idanfath/codewarmup',
    proposal: '',
    video: '',
};

export const contactHref = `mailto:${legalContactEmail}`;

export const sections = {
    howItWorks: 'cara-kerja',
    features: 'fitur',
    faq: 'faq',
};
