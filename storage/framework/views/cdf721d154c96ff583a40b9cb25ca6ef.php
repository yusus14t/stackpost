<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'label' => null,
    'checked' => false,
    'description' => null,
    'id' => null,
    'minimal' => false,
    'labelClass' => '',
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'label' => null,
    'checked' => false,
    'description' => null,
    'id' => null,
    'minimal' => false,
    'labelClass' => '',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $checkboxId = $id ?: ($attributes->get('name')
        ? $attributes->get('name').'-'.\Illuminate\Support\Str::slug((string) $attributes->get('value', 'checkbox'))
        : 'checkbox-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10)));
?>

<label for="<?php echo e($checkboxId); ?>" <?php echo e($attributes->only('class')->class($minimal ? 'group inline-flex cursor-pointer items-center gap-2' : 'group inline-flex cursor-pointer items-start gap-3')); ?>>
    <input
        id="<?php echo e($checkboxId); ?>"
        type="checkbox"
        <?php if($checked): echo 'checked'; endif; ?>
        <?php echo e($attributes->except('class')->class('peer sr-only')); ?>

    >

    <span class="<?php echo e($minimal ? '' : 'mt-0.5 '); ?>inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-[0.4rem] border border-slate-300 bg-white text-white shadow-[0_1px_2px_rgba(15,23,42,0.06)] transition-all duration-150 group-hover:border-[color:rgba(var(--theme-accent-rgb),0.45)] peer-checked:border-[color:var(--theme-accent)] peer-checked:bg-[color:var(--theme-accent)] peer-checked:text-white peer-checked:shadow-[0_0_0_3px_rgba(var(--theme-accent-rgb),0.14)] peer-checked:[&_svg]:opacity-100 dark:border-slate-700 dark:bg-slate-950">
        <svg viewBox="0 0 16 16" aria-hidden="true" class="h-3.5 w-3.5 opacity-0 transition-opacity duration-150" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2">
            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" />
        </svg>
    </span>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($label || trim((string) $slot) !== '' || $description): ?>
        <span class="min-w-0 <?php echo e($minimal ? '' : 'pt-0.5'); ?>">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($label): ?>
                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['block text-sm font-medium', $labelClass]); ?>" style="color: var(--theme-header-text-color);"><?php echo e($label); ?></span>
            <?php elseif(trim((string) $slot) !== ''): ?>
                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['block text-sm font-medium', $labelClass]); ?>" style="color: var(--theme-header-text-color);"><?php echo e($slot); ?></span>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($description): ?>
                <span class="mt-1 block text-sm" style="color: var(--theme-muted-text-color);"><?php echo e($description); ?></span>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</label>
<?php /**PATH C:\Users\yusuf\OneDrive\Documents\stack\resources\themes/app/default/resources/views/components/ui/checkbox.blade.php ENDPATH**/ ?>