<?php
// In-memory identity fixture only: no database reads or writes are needed.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['cache.default' => 'array', 'session.driver' => 'array']);
Illuminate\Support\Facades\DB::listen(function () {
    throw new RuntimeException('This regression must never query application records.');
});
class MobileProfileFixture extends App\Modules\Users\Models\User
{
    public function getRoleNames(): Illuminate\Support\Collection { return collect(['Employee']); }
    public function getAllPermissions(): Illuminate\Support\Collection { return collect([(object) ['name' => 'trips-use']]); }
    public function can($abilities, $arguments = []) { return $abilities === 'trips-use'; }
}
function profileCheck(bool $condition, string $message): void {
    if (! $condition) { throw new RuntimeException($message); }
    echo 'PASS: '.$message.PHP_EOL;
}
$user = new MobileProfileFixture;
$user->setRawAttributes(['id' => 42, 'name' => 'Profile employee', 'middle_name' => 'Middle',
    'email' => 'profile@example.invalid', 'address_line_2' => 'Second address line',
    'village_name' => 'Village', 'post_office' => 'Post office', 'is_active' => true,
    'password' => 'secret-hash', 'remember_token' => 'secret-token']);
foreach ([
    'department' => [App\Modules\Users\Models\Department::class, ['id' => 1, 'name' => 'Field operations', 'code' => 'OPS']],
    'manager' => [App\Modules\Users\Models\User::class, ['id' => 2, 'name' => 'Reporting manager', 'employee_id' => 'EMP-002']],
    'designationRel' => [App\Modules\Users\Models\Designation::class, ['id' => 1, 'name' => 'Manager']],
    'employmentTypeRel' => [App\Modules\Users\Models\EmploymentType::class, ['id' => 1, 'name' => 'Full time']],
    'office' => [App\Modules\Users\Models\Office::class, ['id' => 1, 'name' => 'Regional office', 'address_line_2' => 'Office floor 2']],
] as $relation => [$class, $attributes]) {
    $model = new $class;
    $model->setRawAttributes($attributes);
    $user->setRelation($relation, $model);
}
$request = Illuminate\Http\Request::create('/api/auth/me');
$request->setUserResolver(fn () => $user);
$result = (new App\Modules\Users\Controllers\AuthController)->me($request)->getData(true);
profileCheck($result['user']['department']['name'] === 'Field operations', 'profile exposes department label');
profileCheck($result['user']['manager']['name'] === 'Reporting manager', 'profile exposes reporting manager label');
profileCheck($result['user']['designation_rel']['name'] === 'Manager' && $result['user']['employment_type_rel']['name'] === 'Full time', 'master-data designation and employment labels are serialized');
profileCheck($result['user']['office']['address_line_2'] === 'Office floor 2', 'office details are retained');
profileCheck($result['user']['address_line_2'] === 'Second address line' && $result['user']['post_office'] === 'Post office', 'complete employee address remains available');
profileCheck(! isset($result['user']['password'], $result['user']['remember_token']) && ! str_contains(json_encode($result), 'secret-'), 'credentials remain hidden');
profileCheck($result['roles'] === ['Employee'] && $result['permissions'] === ['trips-use'], 'roles and effective permissions are unchanged');
profileCheck($result['capabilities']['trips-use'] === true && $result['capabilities']['analytics-view'] === false, 'effective capability decisions remain unchanged');
