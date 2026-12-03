import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { UserAvatar } from '@/components/ui/user-avatar';
import { TermsConsentField } from '@/features/auth/components/terms-consent-field';
import auth from '@/routes/auth';

export interface PendingGoogleUser {
    name: string;
    email: string;
    avatar: string | null;
}

interface GoogleConsentFormProps {
    pendingUser: PendingGoogleUser;
}

export function GoogleConsentForm({ pendingUser }: GoogleConsentFormProps) {
    const { data, setData, post, processing, errors, clearErrors } = useForm({
        terms: false,
    });

    const [cancelling, setCancelling] = useState(false);
    const isBusy = processing || cancelling;

    function handleSubmit(e: FormEvent<HTMLFormElement>) {
        e.preventDefault();
        clearErrors();
        post(auth.google.consent.submit.url());
    }

    function handleCancel() {
        router.post(
            auth.google.consent.cancel.url(),
            {},
            {
                onStart: () => setCancelling(true),
                onFinish: () => setCancelling(false),
            },
        );
    }

    return (
        <form onSubmit={handleSubmit} className="flex flex-col gap-5">
            <div className="flex items-center gap-3 rounded-lg border border-border bg-card p-4">
                <UserAvatar
                    user={{
                        name: pendingUser.name,
                        avatar_url: pendingUser.avatar,
                    }}
                    className="size-12 shrink-0"
                />
                <div className="min-w-0 flex-1">
                    <p className="truncate font-semibold text-foreground">
                        {pendingUser.name}
                    </p>
                    <p className="truncate text-sm text-muted-foreground">
                        {pendingUser.email}
                    </p>
                </div>
            </div>

            <TermsConsentField
                id="google-consent-terms"
                checked={data.terms}
                onCheckedChange={(checked) => {
                    setData('terms', checked);

                    if (checked) {
                        clearErrors('terms');
                    }
                }}
                error={errors.terms}
                disabled={isBusy}
            />

            <div className="flex flex-col gap-3">
                <Button type="submit" className="w-full" disabled={isBusy}>
                    {processing ? 'Membuat akun…' : 'Setuju dan buat akun'}
                </Button>

                <Button
                    type="button"
                    variant="outline"
                    className="w-full"
                    onClick={handleCancel}
                    disabled={isBusy}
                >
                    {cancelling ? 'Membatalkan…' : 'Batal'}
                </Button>
            </div>
        </form>
    );
}
