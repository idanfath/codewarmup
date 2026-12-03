export interface FooterLink {
    label: string;
    /** Empty means "not published yet"; the footer shows it as "segera". */
    href: string;
    internal?: boolean;
    external?: boolean;
}

export interface FooterColumn {
    title: string;
    links: FooterLink[];
}
