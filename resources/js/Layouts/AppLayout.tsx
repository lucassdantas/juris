import React, { PropsWithChildren } from 'react';
import Sidebar from '@/Components/Layout/Sidebar';
import Topbar from '@/Components/Layout/Topbar';
import { Head } from '@inertiajs/react';
import { GlobalSearch } from '@/Components/GlobalSearch';
import { useState } from 'react';

export default function AppLayout({ children, title }: PropsWithChildren<{ title?: string }>) {
    const [searchOpen, setSearchOpen] = useState(false);

    return (
        <div className="font-body-md text-on-surface bg-background min-h-screen">
            <Head title={title} />

            <Sidebar />

            <div className="ml-64 min-h-screen flex flex-col">
                <Topbar onSearchClick={() => setSearchOpen(true)} />
                <GlobalSearch open={searchOpen} setOpen={setSearchOpen} />

                <main className="flex-1 p-8 overflow-y-auto">
                    <div className="max-w-7xl mx-auto">
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}
