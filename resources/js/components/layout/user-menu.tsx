import { Link, router } from '@inertiajs/react';
import { LogOut, Monitor, Moon, Settings, Sun } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';

import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/hooks/use-appearance';
import { useConfirm } from '@/hooks/use-confirm';
import { logout } from '@/routes';
import app from '@/routes/app';
import type { Theme } from '@/types/enum';

type UserMenuProps = {
    user: { name: string; email: string };
    /** The element that opens the menu (rendered with `asChild`). */
    children: ReactNode;
    side?: ComponentProps<typeof DropdownMenuContent>['side'];
    align?: ComponentProps<typeof DropdownMenuContent>['align'];
};

const themeOptions: { value: Theme; label: string; icon: typeof Sun }[] = [
    { value: 'light', label: 'Terang', icon: Sun },
    { value: 'dark', label: 'Gelap', icon: Moon },
    { value: 'system', label: 'Ikuti sistem', icon: Monitor },
];

function UserMenu({
    user,
    children,
    side = 'top',
    align = 'start',
}: UserMenuProps) {
    const { theme, update } = useAppearance();
    const [confirm, confirmDialog] = useConfirm();

    const handleLogout = () => {
        confirm({
            title: 'Keluar dari akun?',
            description: 'Kamu perlu masuk lagi untuk lanjut latihan.',
            confirmLabel: 'Keluar',
            cancelLabel: 'Batal',
            destructive: true,
            onConfirm: () => {
                router.post(logout().url);
            },
        });
    };

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>{children}</DropdownMenuTrigger>
                <DropdownMenuContent
                    align={align}
                    side={side}
                    sideOffset={8}
                    className="w-60"
                >
                    <DropdownMenuLabel className="flex flex-col gap-0.5">
                        <span className="truncate font-semibold">
                            {user.name}
                        </span>
                        <span className="truncate text-xs font-normal text-muted-foreground">
                            {user.email}
                        </span>
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem asChild>
                        <Link href={app.settings()}>
                            <Settings aria-hidden="true" />
                            Pengaturan
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuLabel className="text-xs font-normal text-muted-foreground">
                        Tampilan
                    </DropdownMenuLabel>
                    <DropdownMenuRadioGroup
                        value={theme}
                        onValueChange={(value) => update(value as Theme)}
                    >
                        {themeOptions.map(({ value, label, icon: Icon }) => (
                            <DropdownMenuRadioItem key={value} value={value}>
                                <Icon aria-hidden="true" />
                                {label}
                            </DropdownMenuRadioItem>
                        ))}
                    </DropdownMenuRadioGroup>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        variant="destructive"
                        onClick={handleLogout}
                    >
                        <LogOut aria-hidden="true" />
                        Keluar
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            {confirmDialog}
        </>
    );
}

export { UserMenu };
