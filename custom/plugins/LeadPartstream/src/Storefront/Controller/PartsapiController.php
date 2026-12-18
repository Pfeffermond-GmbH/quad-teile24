<?php declare(strict_types=1);

//PartsapiController.php

namespace Lead\Partstream\Storefront\Controller;

use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Defaults;
use Symfony\Component\HttpFoundation\JsonResponse;


#[Route(defaults: ['_routeScope' => ['storefront']])]
class PartsapiController extends StorefrontController
{
    
    private SystemConfigService $systemConfigService;
    private EntityRepository $productRepository;
    private EntityRepository $taxRateRepository;
    private EntityRepository $productManufacturerRepository;

    public function __construct(
        EntityRepository $productRepository,
        EntityRepository $taxRateRepository,
        EntityRepository $productManufacturerRepository,
        SystemConfigService $systemConfigService
        )
    {
        $this->productRepository = $productRepository;
        $this->taxRateRepository = $taxRateRepository;
        $this->productManufacturerRepository = $productManufacturerRepository;
        $this->systemConfigService = $systemConfigService;
    }
    

    
    #[Route( path: '/partsapi', name: 'frontend.example.partsapi',  methods: ['POST'], defaults: ['XmlHttpRequest' => 'true'] )]
    public function partStream(Request $request, SalesChannelContext $context):JsonResponse
    {
              
        //Read POST data
        parse_str($request->request->get('data') , $data);
        
        $channelid = $context->getSalesChannelId();
  
        $response=[];
        $varID="";

        if (isset($data['arisku'])){
    
            //Get Product Id if exists
            $varID=self::getProduct($data['arisku']);
    
                if ($varID!="" and $varID !="error"){
                    //update
                    $rez=self::updateProduct($varID, $data['ariprice']);
                    $response['status']="UPD";
                    if ($rez=="error") { $response['id']=-1; } 
                         else 
                    {$response['id']=$varID;}
        
                } elseif  ($varID !="error")
                {
                //insert
				SELF::logg("START Insert");

                /*
                manufacturerid must be ^[0-9a-f] 32 char long
                manufacturerid are hard coded per client request
                */
                $manufacturerid="00000000000000000000000000000000";
                
                if (isset($data['aribrand'])){
					$brand=$data['aribrand'];
					switch ($brand) {
						case "KYG":
							$manufacturerid="01933ec9f444737898308d7b412f62a0";
							break;
						case "BRP":
							$manufacturerid="01933ec9b75373a0827c3d88f3a43a8f";
							break;
                        case "BRP_SEA":
                            $manufacturerid="01933ec9b539711a9ae406084e157a46";
                            break;
						case "YAM" :
                        case "YAME":
							$manufacturerid="01933ecac3e37236ab66f3053fbc61e2";
							break;
					}
                }
                 
                    $rez=self::insertProduct($data['arisku'], str_replace(array("'", "\"", "&quot;"), "", $data['aridescription'] ) , $data['ariprice'], $manufacturerid, $channelid);
                    $response['status']="INS";
                    if ($rez=="error") { $response['id']=-2; } 
                        else 
                    {$response['id']=$rez;}
                    
                }

        } else {
            // error 
            $response['id']=-3;    
        }

        $response['quantity']=$data['ariqty'];
        return new JsonResponse($response);
    }
    


    //Search Product
    public function getProduct($productnr){
    
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('productNumber', $productnr));
        $product = $this->productRepository->search($criteria,  Context::createDefaultContext())->first();
        
        if ($product){
            return $product->id;
        } else{
            return "";
        }
        

    }   

    

    //Update Product
    public function updateProduct($productId,$price){

        $pstaxid = $this->systemConfigService->get('LeadPartstream.config.pstax');
        $taxval = SELF::getTax($pstaxid);
        $netprice=$price/(1+$taxval/100); //Calculate Net from Gross

        $this->productRepository->update([
            [
                'id' => $productId,
                'price'         => [
                [
                    'currencyId' => Defaults::CURRENCY,
                    'gross'      => $price,
                    'net'        => $netprice,
                    'linked'     => true,
                ]
            ],
            ]
        ], Context::createDefaultContext());

        return $productId;
        
    } //END Update 
 


    //Insert Product
    public function insertProduct($productnumber, $description, $price, $manufacturerid, $channelid){
	
        $pstaxid = $this->systemConfigService->get('LeadPartstream.config.pstax');
        $pscategory = $this->systemConfigService->get('LeadPartstream.config.pscategory');
        $psstock = $this->systemConfigService->get('LeadPartstream.config.psstock');
        $taxval = SELF::getTax($pstaxid);
        $netprice=$price/(1+$taxval/100); //Calculate Net from Gross
        
        $psdelivery = $this->systemConfigService->get('LeadPartstream.config.psdelivery');

        $pid = Uuid::randomHex();

        //If manufacturerId doesn't exist put null
       
        if( !SELF::isManufacturer($manufacturerid)){
            $manufacturerid=null;
        }

        $this->productRepository->create([[
            'id'            => $pid,
            'name'          => $description,
            'taxId'         => $pstaxid,
            'stock'         => $psstock,
            'manufacturerId' => $manufacturerid,
            'price'         => [
                [
                    'currencyId' => Defaults::CURRENCY,
                    'gross'      => $price,
                    'net'        => $netprice,
                    'linked'     => true,
                ]
            ],
            'productNumber' => $productnumber,
            'deliveryTimeId' => $psdelivery,
            'visibilities'  => [
                [
                    'salesChannelId' => $channelid,
                    'visibility'     => ProductVisibilityDefinition::VISIBILITY_ALL,
                ],
            ],
            'categories' => [
                [
                    'id' => $pscategory, 
                ]
            ],

        ]], Context::createDefaultContext());
        
	  	SELF::logg("--INS-3");
        return $pid;
    
    }//END Insert
    
    
    //get TaxRate
    private function getTax($taxRateId): ?float
    {

    $taxRateSearchResult = $this->taxRateRepository->search(new Criteria([$taxRateId]), Context::createDefaultContext());

    if ($taxRateSearchResult->getTotal() > 0) {
        $tax = $taxRateSearchResult->first();
        
        /*
        if (!$tax instanceof TaxEntity) {
            throw new \InvalidArgumentException(
                sprintf('Tax rule with id %s not found taxId missing', $taxRateId)
            );
        }
        */
    
        $productTaxRate = $tax->getTaxRate();
    }

    return $productTaxRate ?? null;
    }
    

    //get Manufacturer
    private function isManufacturer($manufacturerId): bool
    {
         $manufacturerSearchResult = $this->productManufacturerRepository->search(new Criteria([$manufacturerId]), Context::createDefaultContext());
        if ($manufacturerSearchResult->getTotal() > 0) { return true; } else {return false;}
        
    }


    function logg($text){
    $ari_f = fopen(__DIR__ . "/tasklog.txt", "a");
    fwrite($ari_f, date('m/d/Y h:i:s a', time()) . " -  " . microtime()."--" .$text . PHP_EOL);
    fclose($ari_f);
    }
    
    
}
