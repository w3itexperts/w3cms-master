@foreach ($categoryRoots as $root)
    @php
        $groupId = 'g-cat-'.$root->id;
        $children = $root->children ?? collect();
        $hasChildren = $children->isNotEmpty();
        $path = $root->title;
        $isChecked = in_array($root->id, $selectedCategoryIds ?? [], true);
        $isPrimary = ($categoryPrimaryId ?? null) === $root->id;
    @endphp
    <div class="w3a-cat-block" data-parent="{{ $root->title }}">
        @if ($hasChildren)
            <div class="w3a-tr w3a-tr--grp" data-expanded="true">
                <button class="w3a-chevbtn" type="button" aria-expanded="true" aria-controls="{{ $groupId }}" data-target="{{ $groupId }}"><i class="icon-chevron-down chev"></i></button>
                <div class="form-check m-0"><input class="form-check-input w3a-cat-grp" type="checkbox" data-target="{{ $groupId }}" id="w3aGrp-{{ $root->id }}"></div>
                <span class="w3a-tr-lbl">{{ $root->title }} (<span class="w3a-gcount">0</span>)</span>
            </div>
            <div class="w3a-tree-children" id="{{ $groupId }}">
                @foreach ($children as $child)
                    @php
                        $childPath = $root->title;
                        $childChecked = in_array($child->id, $selectedCategoryIds ?? [], true);
                        $childPrimary = ($categoryPrimaryId ?? null) === $child->id;
                    @endphp
                    <div class="w3a-tr w3a-tr--child">
                        <span class="w3a-chev-spacer" aria-hidden="true"></span>
                        <div class="form-check m-0">
                            <input class="form-check-input w3a-cat" type="checkbox" name="category_ids[]" value="{{ $child->id }}"
                                @checked($childChecked)
                                data-group="{{ $groupId }}"
                                data-name="{{ $child->title }}"
                                data-path="{{ $childPath }}"
                                @if($childPrimary) data-primary="1" @endif>
                        </div>
                        <span class="w3a-tr-lbl">{{ $child->title }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="w3a-tr w3a-tr--grp" data-expanded="true">
                <span class="w3a-chev-spacer" aria-hidden="true"></span>
                <div class="form-check m-0">
                    <input class="form-check-input w3a-cat" type="checkbox" name="category_ids[]" value="{{ $root->id }}"
                        @checked($isChecked)
                        data-name="{{ $root->title }}"
                        data-path="{{ $path }}"
                        @if($isPrimary) data-primary="1" @endif>
                </div>
                <span class="w3a-tr-lbl">{{ $root->title }}</span>
            </div>
        @endif
    </div>
@endforeach