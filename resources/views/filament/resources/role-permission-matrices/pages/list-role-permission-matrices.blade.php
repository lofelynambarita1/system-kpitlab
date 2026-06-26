<x-filament-panels::page>
    <style>
        .rpm-card {
            margin-top: 24px;
            overflow-x: auto;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .rpm-table {
            width: 100%;
            min-width: 1120px;
            border-collapse: collapse;
            font-size: 14px;
        }

        .rpm-table th,
        .rpm-table td {
            border: 1px solid #e5e7eb;
            padding: 12px 16px;
            vertical-align: middle;
        }

        .rpm-table thead th {
            position: sticky;
            top: 0;
            z-index: 20;
            background: #f9fafb;
            color: #374151;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .rpm-permission-header,
        .rpm-permission-cell {
            position: sticky;
            left: 0;
            min-width: 320px;
            width: 320px;
            text-align: left;
        }

        .rpm-permission-header {
            z-index: 30 !important;
            background: #f9fafb !important;
        }

        .rpm-permission-cell {
            z-index: 10;
            background: #ffffff;
            color: #111827;
            font-weight: 500;
        }

        .rpm-role-header,
        .rpm-role-cell {
            min-width: 140px;
            width: 140px;
            text-align: center;
        }

        .rpm-module-row td {
            height: 56px;
            background: #f3f4f6;
            color: #374151;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .rpm-permission-row {
            height: 48px;
            background: #ffffff;
        }

        .rpm-permission-row:hover td {
            background: #f9fafb;
        }

        .rpm-permission-row:hover .rpm-permission-cell {
            background: #f9fafb;
        }

        .rpm-checkbox-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rpm-checkbox {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #2563eb;
        }

        @media (prefers-color-scheme: dark) {
            .rpm-card {
                background: #111827;
                border-color: #374151;
            }

            .rpm-table th,
            .rpm-table td {
                border-color: #374151;
            }

            .rpm-table thead th,
            .rpm-permission-header {
                background: #1f2937 !important;
                color: #e5e7eb;
            }

            .rpm-permission-cell,
            .rpm-permission-row {
                background: #111827;
                color: #f9fafb;
            }

            .rpm-module-row td {
                background: #1f2937;
                color: #e5e7eb;
            }

            .rpm-permission-row:hover td,
            .rpm-permission-row:hover .rpm-permission-cell {
                background: #1f2937;
            }
        }
    </style>

    <div class="rpm-card">
        <table class="rpm-table">
            <thead>
                <tr>
                    <th scope="col" class="rpm-permission-header">
                        Permission
                    </th>

                    @foreach ($roles as $role)
                        <th scope="col" class="rpm-role-header">
                            {{ $role['label'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>

            <tbody>
                @foreach ($permissionGroups as $group => $permissions)
                    <tr class="rpm-module-row">
                        <td colspan="{{ count($roles) + 1 }}">
                            {{ $group }}
                        </td>
                    </tr>

                    @foreach ($permissions as $permission)
                        <tr class="rpm-permission-row">
                            <td class="rpm-permission-cell">
                                {{ $permission['label'] }}
                            </td>

                            @foreach ($roles as $role)
                                <td class="rpm-role-cell">
                                    <div class="rpm-checkbox-wrap">
                                        <input
                                            type="checkbox"
                                            wire:model="matrix.{{ $permission['id'] }}.{{ $role['id'] }}"
                                            class="rpm-checkbox"
                                            aria-label="{{ $permission['label'] }} - {{ $role['label'] }}"
                                        >
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
