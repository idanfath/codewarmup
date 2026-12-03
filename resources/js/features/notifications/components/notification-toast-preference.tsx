import { useState } from 'react';
import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Field,
  FieldContent,
  FieldDescription,
  FieldTitle,
} from '@/components/ui/field';
import { Switch } from '@/components/ui/switch';
import { NotificationCategory } from '@/types/enum';
import type { NotificationCategory as NotificationCategoryValue } from '@/types/enum';
import {
  areAllNotificationToastsEnabled,
  getNotificationToastPreferences,
  setAllNotificationToastsEnabled,
  setNotificationToastEnabled,
} from '../lib/notification-toast-preference';

const toastCategories: Array<{
  category: NotificationCategoryValue;
  title: string;
  description: string;
}> = [
    {
      category: NotificationCategory.System,
      title: 'Sistem',
      description: 'Pembaruan akun dan sistem.',
    },
  ];

export function NotificationToastPreference() {
  const [allEnabled, setAllEnabled] = useState(areAllNotificationToastsEnabled);
  const [preferences, setPreferences] = useState(getNotificationToastPreferences);

  const updateEnabled = (
    category: NotificationCategoryValue,
    enabled: boolean,
  ): void => {
    setPreferences(setNotificationToastEnabled(category, enabled));
  };

  const updateAllEnabled = (enabled: boolean): void => {
    setAllEnabled(enabled);
    setAllNotificationToastsEnabled(enabled);
  };

  return (
    <Card className="gap-4">
      <CardHeader>
        <CardTitle>Pemberitahuan pop-up</CardTitle>
        <CardDescription>
          Notifikasi tetap masuk ke halaman ini saat pop-up dimatikan.
        </CardDescription>
      </CardHeader>

      <Field orientation="horizontal">
        <FieldContent>
          <FieldTitle>Semua pop-up</FieldTitle>
          <FieldDescription>
            Matikan untuk menyembunyikan semua pemberitahuan pop-up.
          </FieldDescription>
        </FieldContent>
        <Switch
          checked={allEnabled}
          onCheckedChange={updateAllEnabled}
          aria-label="Tampilkan semua notifikasi pop-up"
        />
      </Field>

      {toastCategories.map((category) => (
        <Field
          key={category.category}
          orientation="horizontal"
          className="border-t pt-4"
        >
          <FieldContent>
            <FieldTitle>{category.title}</FieldTitle>
            <FieldDescription>{category.description}</FieldDescription>
          </FieldContent>
          <Switch
            checked={preferences[category.category]}
            onCheckedChange={(enabled) => updateEnabled(category.category, enabled)}
            aria-label={`Tampilkan notifikasi pop-up ${category.title}`}
            disabled={!allEnabled}
          />
        </Field>
      ))}
    </Card>
  );
}
