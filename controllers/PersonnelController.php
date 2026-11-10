<?php
declare(strict_types=1);

final class PersonnelController
{
    public function __construct(private PersonalVoluntario $personnel) {}
    public function index(): void
    {
        $filters=[];
        foreach(['dni','nombre','rol','turno','estado','pagina'] as $key) {
            $value=$_GET[$key]??($key==='estado'?'1':'');
            if(!is_string($value)||strlen($value)>100) { $this->invalid(); return; }
            $filters[$key]=trim($value);
        }
        $page=$filters['pagina']===''?1:filter_var($filters['pagina'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]]);
        if($page===false || !in_array($filters['estado'],['0','1'],true) || ($filters['dni']!==''&&!preg_match('/^[0-9]{1,15}$/D',$filters['dni'])) || ($filters['rol']!==''&&!in_array($filters['rol'],PersonalVoluntario::ROLES,true)) || !in_array($filters['turno'],['','Manana','Tarde'],true)) { $this->invalid(); return; }
        renderView('personnel/index',['filters'=>$filters,'page'=>$page,'result'=>$this->personnel->search($filters,$page),'detail'=>false]);
    }
    public function detail(): void
    {
        $raw=$_GET['id']??null;
        $id=is_string($raw)?filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):false;
        if($id===false) { $this->invalid(); return; }
        $row=$this->personnel->byId($id);
        if(!$row) { http_response_code(404); echo 'Voluntario no encontrado.'; return; }
        renderView('personnel/index',['filters'=>[],'page'=>1,'result'=>['total'=>1,'rows'=>[$row]],'detail'=>true]);
    }
    private function invalid(): void { http_response_code(400); echo 'Filtros de personal inválidos.'; }
}
