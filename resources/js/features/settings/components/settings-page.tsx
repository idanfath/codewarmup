import { router } from '@inertiajs/react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardTitle } from '@/components/ui/card';
import {
  Drawer,
  DrawerContent,
  DrawerDescription,
  DrawerHeader,
  DrawerTitle,
} from '@/components/ui/drawer';
import { UserAvatar } from '@/components/ui/user-avatar';
import { useConfirm } from '@/hooks/use-confirm';
import { useMediaQuery } from '@/hooks/use-media-query';
import { logout } from '@/routes';

import type { SettingsPageProps } from '../types';
import { AppearanceCard } from './appearance-card';
import { DangerCard } from './danger-card';
import { ProfileForm } from './profile-form';
import { SecurityCard } from './security-card';

export function SettingsPage({ profile, security }: SettingsPageProps) {
  const isDesktop = useMediaQuery('(min-width: 768px)');
  const [editOpen, setEditOpen] = useState(false);
  const [confirm, confirmDialog] = useConfirm();

  const handleLogout = () => {
    confirm({
      title: 'Konfirmasi Keluar',
      description: 'Apakah Anda yakin ingin keluar dari akun Anda?',
      confirmLabel: 'Keluar',
      cancelLabel: 'Batal',
      destructive: true,
      onConfirm: () => {
        router.post(logout().url);
      },
    });
  };

  return (
    <div className="mx-auto flex w-full max-w-[760px] flex-col gap-6 max-md:gap-4">
      <div className="flex flex-col gap-1">
        <h1 className="font-heading text-3xl font-bold tracking-tight max-md:text-2xl">
          Pengaturan
        </h1>
        <p className="text-sm text-muted-foreground max-md:hidden">
          Atur profil, tampilan, dan akunmu.
        </p>
      </div>

      {isDesktop ? (
        <Card className="gap-5">
          <CardTitle>Profil</CardTitle>
          <ProfileForm profile={profile} />
        </Card>
      ) : (
        <>
          <Card className="flex-row items-center gap-4 p-4">
            <UserAvatar
              user={{ name: profile.name, avatar_url: profile.avatar_url }}
              className="size-14 text-lg"
            />
            <div className="flex min-w-0 flex-1 flex-col">
              <span className="truncate font-heading font-bold">{profile.name}</span>
              <span className="truncate text-sm text-muted-foreground">
                {profile.email}
              </span>
            </div>
            <Button
              variant="link"
              size="sm"
              className="text-ember-text"
              onClick={() => setEditOpen(true)}
            >
              Edit
            </Button>
          </Card>
          <Drawer open={editOpen} onOpenChange={setEditOpen}>
            <DrawerContent>
              <DrawerHeader className="text-left group-data-[vaul-drawer-direction=bottom]/drawer-content:text-left">
                <DrawerTitle className="text-lg font-bold">Profil</DrawerTitle>
                <DrawerDescription>Ubah nama dan foto profilmu.</DrawerDescription>
              </DrawerHeader>
              <div className="max-h-[75vh] overflow-y-auto px-4 pb-6">
                <ProfileForm profile={profile} onSaved={() => setEditOpen(false)} />
              </div>
            </DrawerContent>
          </Drawer>
        </>
      )}

      <AppearanceCard />
      <SecurityCard security={security} onLogout={handleLogout} />
      <DangerCard hasPassword={security.has_password} />
      {confirmDialog}
    </div>
  );
}
