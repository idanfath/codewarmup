import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { UserAvatar } from '@/components/ui/user-avatar';
import app from '@/routes/app';

import { useAvatarSelection } from '../hooks/use-avatar-selection';
import type { ProfileFormData, SettingsProfile } from '../types';
import { AvatarActions } from './avatar-actions';

type ProfileFormProps = {
  profile: SettingsProfile;
  onSaved?: () => void;
};

export function ProfileForm({ profile, onSaved }: ProfileFormProps) {
  const form = useForm<ProfileFormData>({
    name: profile.name,
    avatar: null,
    remove_avatar: false,
  });

  const existingUrl =
    profile.has_custom_avatar && !form.data.remove_avatar
      ? (profile.avatar_url ?? undefined)
      : undefined;

  const avatarSelection = useAvatarSelection({
    existingUrl,
    onFileChange: (avatar) =>
      form.setData((data) => ({ ...data, avatar, remove_avatar: false })),
  });

  const dirty =
    form.data.name.trim() !== profile.name ||
    form.data.avatar !== null ||
    form.data.remove_avatar;

  const removeAvatar = () => {
    if (form.data.avatar !== null) {
      form.setData('avatar', null);
      avatarSelection.clearSelection();

      return;
    }

    if (profile.has_custom_avatar) {
      form.setData('remove_avatar', true);
    }
  };

  const canRemove =
    form.data.avatar !== null ||
    (profile.has_custom_avatar && !form.data.remove_avatar);

  const submit = (event: FormEvent) => {
    event.preventDefault();
    form.transform((data) => ({ ...data, _method: 'put' }));
    form.post(app.profile.update.url(), {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        form.setData((data) => ({ ...data, avatar: null, remove_avatar: false }));
        avatarSelection.clearSelection();
        onSaved?.();
      },
    });
  };

  return (
    <form onSubmit={submit} className="flex flex-col gap-5">
      <div className="flex items-center gap-4">
        <UserAvatar
          user={{ name: form.data.name || profile.name, avatar_url: avatarSelection.displayedUrl }}
          className="size-16 text-xl"
        />
        <AvatarActions
          fileInputRef={avatarSelection.inputRef}
          processing={form.processing || avatarSelection.isProcessing}
          canRemove={canRemove}
          onSelect={avatarSelection.handleFileChange}
          onRemove={removeAvatar}
          selectionError={avatarSelection.selectionError}
        />
      </div>

      <Field data-invalid={Boolean(form.errors.name)}>
        <FieldLabel htmlFor="profile-name" className="font-medium">
          Nama
        </FieldLabel>
        <Input
          id="profile-name"
          value={form.data.name}
          onChange={(event) => form.setData('name', event.target.value)}
          aria-invalid={Boolean(form.errors.name)}
          disabled={form.processing}
          autoComplete="name"
        />
        <FieldError>{form.errors.name}</FieldError>
      </Field>

      <Field>
        <FieldLabel htmlFor="profile-email" className="font-medium">
          Email
        </FieldLabel>
        <Input
          id="profile-email"
          value={profile.email}
          readOnly
          className="bg-muted"
        />
        <FieldDescription>
          Email dipakai untuk masuk dan tidak bisa diubah di sini.
        </FieldDescription>
      </Field>
      <FieldError>{form.errors.avatar ?? form.errors.remove_avatar}</FieldError>

      <div className="flex justify-end">
        <Button
          type="submit"
          disabled={!dirty || form.processing || avatarSelection.isProcessing}
        >
          {form.processing ? 'Menyimpan...' : 'Simpan perubahan'}
        </Button>
      </div>
    </form>
  );
}
