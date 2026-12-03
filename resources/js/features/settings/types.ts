export type SettingsProfile = {
  name: string;
  email: string;
  avatar_url: string | null;
  has_custom_avatar: boolean;
};

export type SettingsSecurity = {
  has_password: boolean;
  password_changed_at: string | null;
  google_linked: boolean;
};

export type SettingsPageProps = {
  profile: SettingsProfile;
  security: SettingsSecurity;
};

export type ProfileFormData = {
  name: string;
  avatar: File | null;
  remove_avatar: boolean;
};
