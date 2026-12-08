<template>
    <!-- A short amber line with a small label in capitals, above a heading. The space below comes from the parent. -->
    <div class="flex items-center gap-3">
        <span class="block w-10 h-0.5 bg-brand-accent"></span>
        <p class="text-xs font-semibold tracking-[0.22em] uppercase text-brand-accent">
            <slot></slot>
        </p>
    </div>
</template>
