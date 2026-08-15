export type DashboardTab = "dashboard" | "my-forms" | "submissions" | "insights" | "settings" | "support";

export interface DashboardProfile {
  name?: string | null;
  email?: string | null;
  phone_number?: string | null;
  specialty?: string | null;
  avatar?: string | null;
}
