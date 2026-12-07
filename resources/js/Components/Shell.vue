<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen">
        <header class="border-b border-[#2a261f]">
            <div class="mx-auto flex max-w-[1440px] items-center justify-between px-6 py-4">
                <Link href="/projects" class="text-sm font-semibold tracking-[0.22em] text-[#e4b15a]">STICKREEL</Link>
                <nav class="flex gap-5 text-sm text-[#b7aa9a]">
                    <Link href="/projects" class="hover:text-white">Projects</Link>
                    <Link href="/projects/new" class="hover:text-white">New</Link>
                    <Link href="/system-check" class="hover:text-white">System</Link>
                </nav>
            </div>
        </header>
        <main class="mx-auto max-w-[1440px] px-6 py-8">
            <slot />
        </main>
    </div>
</template>
