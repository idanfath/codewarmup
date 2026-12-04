import type { ReactNode } from 'react';

import { EditorPage } from '@/features/editor/components/editor-page';
import AppLayout from '@/layout/AppLayout';

const Editor: InertiaPageWithLayout = () => <EditorPage />;

Editor.layout = (page: ReactNode) => (
    <AppLayout title="Editor" focus mobileFullscreen>
        {page}
    </AppLayout>
);

export default Editor;
