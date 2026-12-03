export type AvatarData = {
  initials: string;
};

export function getAvatarData(name: string = ''): AvatarData | null {
  const words = name.trim().split(/\s+/).filter(Boolean);
  const initials = words.length
    ? (words[0][0] + (words[1] ? words.at(-1)![0] : '')).toUpperCase()
    : '';

  if (!/^[\p{L}\p{N}]/u.test(initials)) {
    return null;
  }

  return { initials };
}
