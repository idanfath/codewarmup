export type Profile = {
  id: number;
  name: string;
  avatar_url: string | null;
  role?: string | null;
  email?: string;
};

export type ProfilePageProps = {
  profile: Profile;
  is_owner: boolean;
  has_custom_avatar: boolean;
};
