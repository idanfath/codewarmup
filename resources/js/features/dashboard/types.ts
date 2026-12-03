export type DashboardData = {
  account_state: 'active' | 'suspended';
  viewer_name: string;
  role: string | null;
  server_now: string;
};
